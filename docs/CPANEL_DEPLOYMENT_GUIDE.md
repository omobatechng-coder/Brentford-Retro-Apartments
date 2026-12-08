# cPanel Deployment Guide — Brentford Retro Apartments

This platform is engineered specifically for standard **PHP + MySQL cPanel shared hosting** with **no Node.js, no Docker, and no VPS requirement**.

## Server Requirements
- **PHP:** 8.1, 8.2, or 8.3 (enable extensions in cPanel → *Select PHP Version*: `pdo_mysql`, `gd`, `fileinfo`, `mbstring`, `openssl`, `curl`, `json`).
- **Database:** MySQL 5.7+ / 8.0+ or MariaDB 10.3+.
- **Apache:** `mod_rewrite`, `mod_headers`, `mod_expires`, `mod_deflate` (enabled by default on cPanel).
- **SSL:** AutoSSL / Let's Encrypt certificate enabled for HTTPS.

---

## Recommended cPanel Folder Structure (Maximum Security)

Keeping private PHP application files outside `public_html` ensures credentials, SQL backups, and logs can never be exposed publicly:

```
/home/<cpaneluser>/
├── brentford_app/          <-- Upload app/, config/, database/, storage/, views/ here
└── public_html/            <-- Upload the CONTENTS of public/ here
```

### Option A: Standard DocumentRoot (`public/` directly inside a dedicated folder or subdomain)
If you point your domain/subdomain DocumentRoot directly to `/home/<cpaneluser>/brentford/public`, extract the release ZIP into `/home/<cpaneluser>/brentford/` — zero path adjustments needed!

### Option B: Shared `public_html/` Root
If your main domain is locked to `/home/<cpaneluser>/public_html/`:
1. Upload `app/`, `config/`, `database/`, `storage/`, `views/` into `/home/<cpaneluser>/brentford_core/`.
2. Upload the contents of `public/` into `/home/<cpaneluser>/public_html/`.
3. Update the `require_once` bootstrap path in three entry files:
   - `public_html/index.php` → `require_once dirname(__DIR__) . '/brentford_core/app/bootstrap.php';`
   - `public_html/setup.php` → `require_once dirname(__DIR__) . '/brentford_core/app/bootstrap.php';`
   - `public_html/admin/index.php` → `require_once dirname(__DIR__, 2) . '/brentford_core/app/bootstrap.php';`
4. Update `PUBLIC_PATH` in `app/bootstrap.php` to `dirname(__DIR__) . '/../public_html'` (or the exact absolute path to `public_html`).

---

## Step-by-Step Deployment

### 1. Create MySQL Database & User in cPanel
1. Open **cPanel → MySQL Databases** (or *Manage My Databases*).
2. Create a database (e.g., `cpaneluser_brentford`).
3. Create a database user with a strong generated password.
4. Assign the user to the database with **ALL PRIVILEGES**.

### 2. Configure `config/config.php`
1. Copy `config/config.example.php` to `config/config.php`.
2. Fill in your cPanel database name, username, password, `app_url` (`https://yourdomain.com`), and a random 64-character `app_key`.
3. Set `'app_env' => 'production'` and `'force_https' => true` once SSL is active.

### 3. Verify Folder Permissions
- `public/uploads/media/` → `0755` (writable by PHP for Media Library uploads & WebP optimization)
- `storage/backups/`, `storage/logs/`, `storage/private/` → `0750` (writable by PHP; blocked from HTTP by `.htaccess`)
- `config/config.php` → `0640`

### 4. Run First-Time Setup Wizard
1. Visit `https://yourdomain.com/setup.php`.
2. Click **Install Database Tables Now** to import all 33 tables (`database/schema.sql`) and migrate Brentford Retro Apartments' official content (`database/seed.sql`).
3. Create your **three initial administrator accounts** with strong unique passwords (10+ characters).
4. Once complete, `setup.php` automatically locks itself. **Delete `setup.php` from the server** as an additional production safeguard.

### 5. Enable HTTPS Redirect in `.htaccess`
Open `public/.htaccess` and uncomment lines 5–6:
```apache
RewriteCond %{HTTPS} !=on
RewriteRule ^ https://%{HTTP_HOST}%{REQUEST_URI} [L,R=301]
```

### 6. Optional Scheduled Cron Jobs (cPanel → Cron Jobs)
- **Auto-expire abandoned booking holds (every 15 min):**
  ```bash
  */15 * * * * /usr/local/bin/php -r 'require "/home/<user>/brentford/app/bootstrap.php"; ReservationEngine::expireStaleHolds();'
  ```
- **Nightly automatic SQL database backup (daily at 2:30 AM):**
  ```bash
  30 2 * * * /usr/local/bin/php -r 'require "/home/<user>/brentford/app/bootstrap.php"; BackupService::createBackup("scheduled", "Nightly cPanel cron backup", null);'
  ```

### 7. Optional External Integrations (Configure in Admin → System Settings)
| Integration | Required External Credentials | Webhook / Endpoint |
|---|---|---|
| **WhatsApp Business Cloud API** | Meta Phone Number ID, Permanent Access Token, Approved Templates | `https://yourdomain.com/api/webhook/whatsapp` |
| **Paystack Online Payments** | Paystack Public Key & Secret Key | `https://yourdomain.com/api/webhook/paystack` |
| **Flutterwave Online Payments** | Public Key, Secret Key & Webhook `verif-hash` | `https://yourdomain.com/api/webhook/flutterwave` |
| **SMTP Transactional Email** | cPanel Email Host (`mail.yourdomain.com`), Port 587/465, SMTP User/Password | Configured in Admin → System Settings |
| **Termii SMS Alerts** | Termii API Key & Sender ID | Configured in Admin → System Settings |
| **Google Analytics & Search Console** | GA4 Measurement ID (`G-XXXX`) & GSC Verification Meta Code | Configured in Admin → SEO & Location |
