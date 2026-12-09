<?php
declare(strict_types=1);

/**
 * Brentford Retro Apartments - Secure First-Time Setup Wizard
 * Creates database tables (if empty) and initializes exactly three administrator accounts.
 * Locks itself permanently once initial administrators exist.
 */

require_once dirname(__DIR__) . '/app/bootstrap.php';

$lockFile = STORAGE_PATH . '/private/setup.lock';
$configFile = BASE_PATH . '/config/config.php';
$configExists = is_file($configFile) || getenv('BRENTFORD_ENV_CONFIG') === '1';
$existingAdmins = 0;
$dbReady = false;
$dbError = '';
$errors = [];
$success = '';

// Step 0: Allow creating config/config.php securely from the browser on fresh cPanel installs
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$configExists && (string)($_POST['action'] ?? '') === 'save_db_config') {
    verify_csrf();
    $dbHost = trim((string)($_POST['db_host'] ?? 'localhost')) ?: 'localhost';
    $dbPort = max(1, (int)($_POST['db_port'] ?? 3306));
    $dbName = trim((string)($_POST['db_name'] ?? ''));
    $dbUser = trim((string)($_POST['db_user'] ?? ''));
    $dbPass = (string)($_POST['db_pass'] ?? '');
    $siteUrl = rtrim(trim((string)($_POST['app_url'] ?? app_url('/'))), '/');

    if ($dbName === '' || $dbUser === '') {
        $errors[] = 'Database name and database username are required.';
    } else {
        try {
            $dsn = sprintf('mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4', $dbHost, $dbPort, $dbName);
            new PDO($dsn, $dbUser, $dbPass, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);

            $appKey = bin2hex(random_bytes(32));
            $phpCode = "<?php\n"
                . "declare(strict_types=1);\n\n"
                . "return [\n"
                . "    'app_env'     => 'production',\n"
                . "    'app_url'     => " . var_export($siteUrl, true) . ",\n"
                . "    'app_key'     => " . var_export($appKey, true) . ",\n"
                . "    'timezone'    => 'Africa/Lagos',\n"
                . "    'force_https' => " . (str_starts_with($siteUrl, 'https://') ? 'true' : 'false') . ",\n"
                . "    'db'          => [\n"
                . "        'host'     => " . var_export($dbHost, true) . ",\n"
                . "        'port'     => " . $dbPort . ",\n"
                . "        'database' => " . var_export($dbName, true) . ",\n"
                . "        'username' => " . var_export($dbUser, true) . ",\n"
                . "        'password' => " . var_export($dbPass, true) . ",\n"
                . "        'charset'  => 'utf8mb4',\n"
                . "    ],\n"
                . "];\n";

            if (@file_put_contents($configFile, $phpCode) === false) {
                $errors[] = 'Connected to MySQL successfully, but could not write config/config.php. Check folder permissions on config/ (755).';
            } else {
                @chmod($configFile, 0640);
                Database::configure([
                    'host' => $dbHost, 'port' => $dbPort, 'database' => $dbName,
                    'username' => $dbUser, 'password' => $dbPass, 'charset' => 'utf8mb4',
                ]);
                $configExists = true;
                $success = 'Database connected and config/config.php saved securely! Now install the database tables below.';
            }
        } catch (Throwable $e) {
            $errors[] = 'Could not connect to MySQL with those credentials: ' . $e->getMessage();
        }
    }
}

if ($configExists) {
    try {
        $pdo = Database::pdo();
        $dbReady = true;
        $tables = $pdo->query("SHOW TABLES LIKE 'admins'")->fetchAll();
        if ($tables) {
            $existingAdmins = (int)Database::fetchColumn('SELECT COUNT(*) FROM admins', [], 0);
        }
    } catch (Throwable $e) {
        $dbError = $e->getMessage();
    }
}

if (is_file($lockFile) || $existingAdmins >= 3) {
    http_response_code(403);
    ?>
    <!DOCTYPE html><html lang="en"><head><meta charset="UTF-8"><title>Setup Locked</title>
    <style>body{font-family:Georgia,serif;background:#FBF7EE;color:#2B2320;display:flex;align-items:center;justify-content:center;min-height:100vh;margin:0;}
    .card{background:#fff;border:1px solid #E5DCC8;padding:2.5rem;max-width:480px;border-radius:10px;text-align:center;box-shadow:0 16px 40px rgba(43,35,32,.08);}
    a{display:inline-block;margin-top:1rem;background:#8A151B;color:#fff;padding:.75rem 1.5rem;border-radius:6px;text-decoration:none;font-family:system-ui,sans-serif;font-size:.9rem;}</style>
    </head><body><div class="card"><h1>Initial Setup Complete</h1>
    <p>Brentford Retro Apartments is already initialized with its administrator accounts. For security, please remove <code>public/setup.php</code> on production cPanel servers.</p>
    <a href="/admin">Open Administration Portal</a></div></body></html>
    <?php
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $dbReady) {
    verify_csrf();
    $action = (string)($_POST['action'] ?? '');

    if ($action === 'install_schema') {
        try {
            $schemaSql = file_get_contents(BASE_PATH . '/database/schema.sql');
            $seedSql   = file_get_contents(BASE_PATH . '/database/seed.sql');
            $pdo = Database::pdo();
            $pdo->exec('SET FOREIGN_KEY_CHECKS = 0');
            foreach ([$schemaSql, $seedSql] as $sqlBatch) {
                // Execute via simple delimiter split safe for our schema/seed files
                $lines = explode("\n", (string)$sqlBatch);
                $buf = '';
                foreach ($lines as $line) {
                    $trim = trim($line);
                    if ($trim === '' || str_starts_with($trim, '--')) continue;
                    $buf .= $line . "\n";
                    if (str_ends_with($trim, ';')) {
                        $pdo->exec($buf);
                        $buf = '';
                    }
                }
            }
            $pdo->exec('SET FOREIGN_KEY_CHECKS = 1');
            $success = 'Database schema and Brentford Retro Apartments content migrated successfully. Now configure your three initial administrator accounts below.';
        } catch (Throwable $e) {
            $errors[] = 'Database installation error: ' . $e->getMessage();
        }
    } elseif ($action === 'create_admins') {
        $accounts = [
            ['role_id' => 1, 'label' => 'Administrator 1 (General Manager)', 'name' => trim((string)($_POST['name_1'] ?? '')), 'username' => trim((string)($_POST['user_1'] ?? '')), 'email' => trim((string)($_POST['email_1'] ?? '')), 'password' => (string)($_POST['pass_1'] ?? '')],
            ['role_id' => 2, 'label' => 'Administrator 2 (Front Desk Manager)', 'name' => trim((string)($_POST['name_2'] ?? '')), 'username' => trim((string)($_POST['user_2'] ?? '')), 'email' => trim((string)($_POST['email_2'] ?? '')), 'password' => (string)($_POST['pass_2'] ?? '')],
            ['role_id' => 3, 'label' => 'Administrator 3 (Finance & Content Manager)', 'name' => trim((string)($_POST['name_3'] ?? '')), 'username' => trim((string)($_POST['user_3'] ?? '')), 'email' => trim((string)($_POST['email_3'] ?? '')), 'password' => (string)($_POST['pass_3'] ?? '')],
        ];
        $seenUsers = [];
        $seenEmails = [];
        foreach ($accounts as $acc) {
            if ($acc['name'] === '' || $acc['username'] === '' || !filter_var($acc['email'], FILTER_VALIDATE_EMAIL)) {
                $errors[] = "{$acc['label']}: Full name, username, and valid email are required.";
            }
            if (strlen($acc['password']) < 10) {
                $errors[] = "{$acc['label']}: Password must be at least 10 characters.";
            }
            if (in_array(strtolower($acc['username']), $seenUsers, true)) {
                $errors[] = "Duplicate username: {$acc['username']}.";
            }
            if (in_array(strtolower($acc['email']), $seenEmails, true)) {
                $errors[] = "Duplicate email: {$acc['email']}.";
            }
            $seenUsers[] = strtolower($acc['username']);
            $seenEmails[] = strtolower($acc['email']);
        }

        if (!$errors) {
            Database::transaction(function () use ($accounts): void {
                foreach ($accounts as $acc) {
                    Database::insert('admins', [
                        'role_id'       => $acc['role_id'],
                        'full_name'     => $acc['name'],
                        'username'      => $acc['username'],
                        'email'         => $acc['email'],
                        'password_hash' => password_hash($acc['password'], PASSWORD_DEFAULT),
                        'is_active'     => 1,
                    ]);
                }
            });
            @file_put_contents($lockFile, 'Locked at ' . date('c'));
            Logger::activity('initial_setup_completed', 'system', 'setup', 'Initialized 3 administrator accounts via setup wizard');
            flash('success', 'Setup completed! Three initial administrator accounts are ready. Sign in below.');
            redirect('/admin?module=login');
        }
    }
}

$schemaInstalled = false;
if ($dbReady) {
    $schemaInstalled = (bool)Database::pdo()->query("SHOW TABLES LIKE 'admins'")->fetch();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Initial Setup - Brentford Retro Apartments</title>
<style>
  :root{--burg:#8A151B;--gold:#C9A227;--cream:#FBF7EE;--ink:#2B2320;--line:#E5DCC8;}
  *{box-sizing:border-box;}
  body{font-family:system-ui,-apple-system,sans-serif;background:var(--cream);color:var(--ink);margin:0;padding:2rem 1rem;}
  .container{max-width:780px;margin:0 auto;background:#fff;border:1px solid var(--line);border-radius:12px;padding:2.2rem;box-shadow:0 20px 50px rgba(43,35,32,.08);}
  h1{font-family:Georgia,serif;margin:0 0 .4rem;color:var(--ink);}
  .sub{color:#6E6257;margin:0 0 1.6rem;}
  .alert{padding:1rem;border-radius:8px;margin-bottom:1.2rem;font-size:.92rem;}
  .alert-err{background:#FCE8E9;color:#8A151B;border:1px solid #F1B9BC;}
  .alert-ok{background:#E8F5EE;color:#1E6B45;border:1px solid #B5DFC7;}
  .card{background:var(--cream);border:1px solid var(--line);border-radius:8px;padding:1.2rem 1.4rem;margin-bottom:1.2rem;}
  .card h3{margin:0 0 .9rem;font-family:Georgia,serif;font-size:1.05rem;color:var(--burg);}
  .grid{display:grid;grid-template-columns:1fr 1fr;gap:.9rem;}
  label{display:block;font-size:.78rem;text-transform:uppercase;letter-spacing:.08em;color:#6E6257;margin-bottom:.3rem;}
  input{width:100%;padding:.65rem .8rem;border:1px solid #D9CEB8;border-radius:6px;font-size:.92rem;}
  button{background:var(--burg);color:#fff;border:none;padding:.85rem 1.6rem;border-radius:6px;font-size:.95rem;cursor:pointer;font-weight:600;}
  button:hover{background:#6C0F14;}
  @media(max-width:640px){.grid{grid-template-columns:1fr;}}
</style>
</head>
<body>
<div class="container">
  <h1>Brentford Retro Apartments - Platform Setup</h1>
  <p class="sub">Securely initialize the MySQL database and create your three initial administrator accounts (passwords are hashed and never stored in source code).</p>

  <?php if ($dbError): ?>
    <div class="alert alert-err"><strong>Database Connection Error:</strong> <?= e($dbError) ?><br>Verify <code>config/config.php</code> database credentials.</div>
  <?php endif; ?>
  <?php foreach ($errors as $err): ?>
    <div class="alert alert-err"><?= e($err) ?></div>
  <?php endforeach; ?>
  <?php if ($success): ?>
    <div class="alert alert-ok"><?= e($success) ?></div>
  <?php endif; ?>

  <?php if (!$configExists): ?>
    <form method="post">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="save_db_config">
      <div class="card">
        <h3>Step 0: Connect Your cPanel MySQL Database</h3>
        <p style="font-size:.9rem;margin-top:0;color:#6E6257;">Enter the MySQL database details created in cPanel &gt; MySQL Databases. This securely creates <code>config/config.php</code> automatically.</p>
        <div class="grid">
          <div><label>Website URL</label><input type="url" name="app_url" required value="<?= e($_POST['app_url'] ?? rtrim(app_url('/'), '/')) ?>"></div>
          <div><label>Database Host</label><input type="text" name="db_host" required value="<?= e($_POST['db_host'] ?? 'localhost') ?>"></div>
          <div><label>Database Name</label><input type="text" name="db_name" required placeholder="cpaneluser_brentford" value="<?= e($_POST['db_name'] ?? '') ?>"></div>
          <div><label>Database Username</label><input type="text" name="db_user" required placeholder="cpaneluser_dbuser" value="<?= e($_POST['db_user'] ?? '') ?>"></div>
          <div><label>Database Password</label><input type="password" name="db_pass" required></div>
          <div><label>Database Port</label><input type="number" name="db_port" value="<?= e($_POST['db_port'] ?? '3306') ?>"></div>
        </div>
        <div style="margin-top:1rem;"><button type="submit">Test Connection &amp; Save Database Config</button></div>
      </div>
    </form>
  <?php elseif ($dbReady && !$schemaInstalled): ?>
    <form method="post">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="install_schema">
      <div class="card">
        <h3>Step 1: Install Database Schema &amp; Brentford Retro Apartments Content</h3>
        <p style="font-size:.92rem;margin-top:0;">This imports all 33 relational tables and migrates the official Brentford Retro Apartments suites, rates, amenities, contact details, and media records.</p>
        <button type="submit">Install Database Tables Now</button>
      </div>
    </form>
  <?php elseif ($dbReady): ?>
    <form method="post">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="create_admins">
      <p style="font-size:.92rem;"><strong>Step 2:</strong> Create exactly <strong>three</strong> initial administrator accounts. Each password must be at least 10 characters.</p>

      <?php
      $defs = [
          [1, 'Administrator 1 - General Manager (Super Admin)', 'Full access to all modules, settings, users & backups'],
          [2, 'Administrator 2 - Front Desk & Operations Manager', 'Front desk, reservations, housekeeping, maintenance, guests & WhatsApp'],
          [3, 'Administrator 3 - Finance & Content Manager', 'Payments, invoices, reports, rates, media library, CMS & SEO'],
      ];
      foreach ($defs as [$idx, $title, $desc]): ?>
      <div class="card">
        <h3><?= e($title) ?></h3>
        <p style="margin:-.5rem 0 1rem;font-size:.82rem;color:#6E6257;"><?= e($desc) ?></p>
        <div class="grid">
          <div><label>Full Name</label><input type="text" name="name_<?= $idx ?>" required value="<?= e($_POST["name_{$idx}"] ?? '') ?>"></div>
          <div><label>Username</label><input type="text" name="user_<?= $idx ?>" required value="<?= e($_POST["user_{$idx}"] ?? '') ?>"></div>
          <div><label>Email Address</label><input type="email" name="email_<?= $idx ?>" required value="<?= e($_POST["email_{$idx}"] ?? '') ?>"></div>
          <div><label>Password (min 10 chars)</label><input type="password" name="pass_<?= $idx ?>" minlength="10" required></div>
        </div>
      </div>
      <?php endforeach; ?>
      <button type="submit">Create 3 Administrator Accounts &amp; Lock Setup</button>
    </form>
  <?php endif; ?>
</div>
</body>
</html>
