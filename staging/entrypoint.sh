#!/usr/bin/env bash
set -euo pipefail

export PORT="${PORT:-10000}"
export BRENTFORD_ENV_CONFIG="1"
export APP_ENV="${APP_ENV:-staging}"
export DB_HOST="${DB_HOST:-127.0.0.1}"
export DB_PORT="${DB_PORT:-3306}"
export DB_DATABASE="${DB_DATABASE:-brentford_staging}"
export DB_USERNAME="${DB_USERNAME:-brentford_stg}"

if [ -z "${DB_PASSWORD:-}" ]; then
  echo "ERROR: DB_PASSWORD environment variable is required." >&2
  exit 1
fi

# Configure Apache listening port dynamically for Render
sed -i "s/^Listen .*/Listen ${PORT}/" /etc/apache2/ports.conf || echo "Listen ${PORT}" > /etc/apache2/ports.conf
sed -i "s/\${PORT}/${PORT}/g" /etc/apache2/sites-available/000-default.conf

# Initialize MariaDB data directory if empty
if [ ! -d "/var/lib/mysql/mysql" ]; then
  mariadb-install-db --user=mysql --datadir=/var/lib/mysql >/dev/null
fi

# Start MariaDB bound strictly to localhost (127.0.0.1)
mkdir -p /run/mysqld
chown -R mysql:mysql /run/mysqld /var/lib/mysql
mysqld_safe --user=mysql --bind-address=127.0.0.1 --port=3306 --skip-name-resolve >/var/log/mariadb-staging.log 2>&1 &

# Wait for MariaDB readiness
for i in $(seq 1 40); do
  if mysqladmin ping -h 127.0.0.1 --silent 2>/dev/null; then
    break
  fi
  sleep 0.5
done

# Create staging database & user safely
mariadb -u root <<SQL
CREATE DATABASE IF NOT EXISTS \`${DB_DATABASE}\` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER IF NOT EXISTS '${DB_USERNAME}'@'127.0.0.1' IDENTIFIED BY '${DB_PASSWORD}';
CREATE USER IF NOT EXISTS '${DB_USERNAME}'@'localhost' IDENTIFIED BY '${DB_PASSWORD}';
ALTER USER '${DB_USERNAME}'@'127.0.0.1' IDENTIFIED BY '${DB_PASSWORD}';
ALTER USER '${DB_USERNAME}'@'localhost' IDENTIFIED BY '${DB_PASSWORD}';
GRANT ALL PRIVILEGES ON \`${DB_DATABASE}\`.* TO '${DB_USERNAME}'@'127.0.0.1';
GRANT ALL PRIVILEGES ON \`${DB_DATABASE}\`.* TO '${DB_USERNAME}'@'localhost';
FLUSH PRIVILEGES;
SQL

# Import schema & seed if not yet initialized
TABLE_COUNT=$(mariadb -u root -N -e "SELECT COUNT(*) FROM information_schema.tables WHERE table_schema='${DB_DATABASE}';")
if [ "${TABLE_COUNT}" -eq 0 ]; then
  echo "Initializing staging MySQL schema & Brentford Retro Apartments seed..."
  mariadb -u root "${DB_DATABASE}" < /var/www/html/database/schema.sql
  mariadb -u root "${DB_DATABASE}" < /var/www/html/database/seed.sql
fi

# Initialize 3 staging admin accounts strictly from Render environment variables
php -r '
require "/var/www/html/app/bootstrap.php";
$cnt = (int)Database::fetchColumn("SELECT COUNT(*) FROM admins", [], 0);
$gmPass  = getenv("STAGING_GM_PASS")  ?: "";
$fdPass  = getenv("STAGING_FD_PASS")  ?: "";
$finPass = getenv("STAGING_FIN_PASS") ?: "";
if ($cnt === 0 && $gmPass !== "" && $fdPass !== "" && $finPass !== "") {
    $accounts = [
        [1, "General Manager (Staging)", "gm_brentford", "gm@staging.brentfordretro.local", $gmPass],
        [2, "Front Desk Manager (Staging)", "frontdesk_brentford", "frontdesk@staging.brentfordretro.local", $fdPass],
        [3, "Finance & Content Manager (Staging)", "finance_brentford", "finance@staging.brentfordretro.local", $finPass],
    ];
    foreach ($accounts as [$roleId, $name, $user, $email, $pass]) {
        Database::insert("admins", [
            "role_id"       => $roleId,
            "full_name"     => $name,
            "username"      => $user,
            "email"         => $email,
            "password_hash" => password_hash($pass, PASSWORD_DEFAULT),
            "is_active"     => 1,
        ]);
    }
    file_put_contents(STORAGE_PATH . "/private/setup.lock", "Staging initialized at " . date("c"));
    echo "Initialized 3 staging admin accounts.\n";
}
'

chown -R www-data:www-data /var/www/html/storage /var/www/html/public/uploads
echo "Starting Apache on port ${PORT}..."
exec apache2-foreground
