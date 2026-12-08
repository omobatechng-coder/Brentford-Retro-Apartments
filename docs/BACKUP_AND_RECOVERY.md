# Database Backup, Off-Site Storage & Verified Recovery Guide

## 1. Creating Manual Backups
1. Sign in as a **General Manager (Super Admin)** and navigate to **Admin → Database Backups**.
2. Enter an optional label (e.g., `Before Festive Rate Update`) and click **Create SQL Backup Now**.
3. The backup engine exports all 33 relational tables (schema + data) using pure PHP PDO — compatible with all cPanel hosts even when shell `mysqldump` is disabled.
4. Backup files are stored privately in `storage/backups/` (protected from direct HTTP download via `.htaccess`).

## 2. Off-Site Backup Best Practice
- Weekly (or daily during peak occupancy), click **Download SQL** on the latest backup and save an encrypted copy off-site (e.g., Google Drive / management computer).
- Also back up `public/uploads/media/` periodically via cPanel → *Backup Wizard* or File Manager so uploaded property photographs are preserved alongside the SQL database.

## 3. Restoring a Database Backup
### Option A: One-Click Restoration inside Admin Portal
1. Go to **Admin → Database Backups**.
2. Click **Restore** next to the target snapshot.
3. **Safety Guarantee:** Before modifying any table, `BackupService::restoreBackup()` automatically creates a `pre_restore` safety snapshot so you can always undo a restore.

### Option B: Emergency cPanel phpMyAdmin Restoration
If the application itself is unreachable:
1. Open **cPanel → phpMyAdmin** and select your Brentford database.
2. Open the **Import** tab, upload your downloaded `.sql` backup file, and click **Go**.

## 4. NDPA 2023 Guest Data Protection
- Under **Admin → Guest CRM → Guest Profile**, authorized staff can export a guest's personal data package (**NDPA Data Export (JSON)**) or execute **NDPA Erasure / Anonymize**, which redacts personal identifiers while preserving statutory financial accounting totals.
