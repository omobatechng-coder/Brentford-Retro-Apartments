# Brentford Retro Apartments — Complete Hotel Website & Management Platform

A complete, production-ready hospitality website, live reservation engine, WhatsApp Business workflow, and full hotel operations & administration portal built exclusively with **HTML5, CSS3, JavaScript, PHP 8+, and MySQL / MariaDB** — designed for **standard cPanel shared hosting with zero Node.js runtime dependency**.

## Business Identity (Migrated from `preview NEW.html`)
- **Business Name:** Brentford Retro Apartments
- **Brand Positioning:** Vintage Elegance, Modern Comfort
- **Official Standardised Address:** House 1, Queen Amina Road, Ungwan Rimi, Kaduna State, Nigeria
- **WhatsApp:** +234 812 101 6655 (`0812 101 6655`)
- **Telephone:** +234 905 555 0267 (`0905 555 0267`)
- **Check-in / Check-out:** 1:00 PM / 12:00 PM *(fully editable in Admin → System Settings)*
- **Initial Suite Categories:** Studio Room (₦70,000), Executive Suite (₦100,000), VIP Suite (₦150,000), Presidential Suite (₦200,000) *(all editable in Admin → Rooms & Suites)*

## Architecture Overview

```
Brentford-Retro-Apartments/
├── app/            # Core PHP services (Database, Auth/2FA, MediaManager, PricingEngine, ReservationEngine, WhatsAppService, PaymentService, InvoiceService, Mailer, AnalyticsService, BackupService)
├── config/         # config.example.php (copy to config.php on deployment; blocked via .htaccess)
├── database/       # schema.sql (33 relational tables) & seed.sql (exact migrated Brentford content)
├── docs/           # cPanel Deployment, Admin Operations, Backup/Recovery & Testing Report
├── public/         # Web root (DocumentRoot / public_html): index.php, admin/index.php, setup.php, .htaccess, assets/, uploads/media/
├── storage/        # Private SQL backups, error logs, setup.lock (blocked via .htaccess)
├── views/          # Public website views (14+ pages) & Admin PMS/CMS views (22 modules)
└── router.php      # Local PHP built-in server router mirroring cPanel .htaccess clean URLs
```

## Quick Start (Local Preview)
1. Ensure PHP 8.1+ (with `pdo_mysql`, `gd`, `fileinfo`, `mbstring`, `openssl`, `curl`) and MySQL/MariaDB are installed.
2. Copy `config/config.example.php` to `config/config.php` and set your local MySQL credentials.
3. Start the server:
   ```bash
   php -S 0.0.0.0:8080 -t public router.php
   ```
4. Visit `http://localhost:8080/setup.php` to install the schema/seed and create the **three initial administrator accounts**.

## Documentation
- [cPanel Deployment Guide](docs/CPANEL_DEPLOYMENT_GUIDE.md)
- [Administrator Setup & Daily Hotel Operations](docs/ADMIN_SETUP_AND_OPERATIONS.md)
- [Database Backup & Recovery Guide](docs/BACKUP_AND_RECOVERY.md)
- [Quality Assurance & Testing Report](docs/TESTING_REPORT.md)
