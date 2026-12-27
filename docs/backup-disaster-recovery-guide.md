# RDH Academy — Backup & Disaster Recovery Guide

## 1. Current Backup Architecture (`AdminBackupController`)
- **Storage Location:** `storage/app/private/backups` (outside `public/` — never web-accessible).
- **Supported Formats:** SQLite binary snapshot (`.sqlite`), SQLite-to-MySQL export (`.sql`), and MySQL/SQLite full SQL dump (`.sql`).
- **Integrity Verification:** `POST /admin/backups/{filename}/verify` computes SHA-256 checksum, runs `PRAGMA integrity_check` on `.sqlite` backups, and logs `database.backup_verified`.
- **Production Restore Safeguard:** `POST /admin/backups/{filename}/restore` **strictly blocks** execution when `APP_ENV=production` (`403 Forbidden`), preventing accidental overwrite of the live database from the web UI.

## 2. Automated Production Backup & Retention (Hostinger)
- Enable Hostinger **Daily Automated Backups** (hPanel → Files → Backups) for both `public_html` (media/uploads in `storage/app/public` & private videos in `storage/app/private`) and MySQL databases.
- Optionally schedule a weekly cron `mysqldump` to a private off-web folder (`/home/USER/backups/`) with 14–30 day retention (`find /home/USER/backups -mtime +30 -delete`).

## 3. Secure Production Restoration Procedure
1. Enable maintenance mode: `php artisan down`
2. Take a safety dump of the current database before restoring.
3. Restore via CLI (`mysql -u USER -p DB_NAME < backup.sql`) or hPanel phpMyAdmin Import.
4. Restore `storage/app/` media/private files from Hostinger backup if needed.
5. Run `php artisan migrate --force && php artisan optimize:clear`
6. Bring application back online: `php artisan up`
