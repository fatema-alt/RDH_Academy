# RDH Academy — Hostinger Deployment Guide

**Verified Environment Compatibility:**
- **PHP:** Tested on PHP 8.2.12 (`bcmath`, `ctype`, `curl`, `dom`, `fileinfo`, `intl`, `json`, `mbstring`, `openssl`, `pdo_mysql`, `pdo_sqlite`, `tokenizer`, `xml`, `zip` all present).
- **Document Root:** Root `.htaccess` already forwards requests from `public_html` to `public/index.php` and serves `public/` static assets directly.
- **Assets:** `public/build/` is committed in Git because `.github/workflows/deploy.yml` and `deploy.sh` run `composer install` without Node/npm on the server.

---

## Option 1: Hostinger Shared Hosting (hPanel, No Supervisor/Root)

1. **Create MySQL Database & User** in hPanel → Databases → Management.
2. **Upload / Pull Repository** into `public_html` (or domain root). Ensure `.htaccess` at project root and `public/.htaccess` are intact.
3. **Configure `.env`:**
   - `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL=https://your-domain.com`
   - `DB_CONNECTION=mysql`, `DB_HOST=127.0.0.1` (or `localhost`), `DB_DATABASE=...`, `DB_USERNAME=...`, `DB_PASSWORD=...`
   - `SESSION_DRIVER=database`, `CACHE_STORE=database`, `QUEUE_CONNECTION=database`
   - Configure `MAIL_*` SMTP credentials (never leave `MAIL_MAILER=log` in production).
4. **Permissions & Storage Symlink:**
   - Ensure `storage/` and `bootstrap/cache/` are writable (`775` / `755`).
   - Run `php artisan storage:link` (or create symlink via hPanel/cron if SSH is disabled).
5. **Database Migration & One-Time RBAC Seeding:**
   - Run `php artisan migrate --force`
   - Run `php artisan db:seed --force` (required once so the new granular permissions and 15 roles exist in MySQL; preserves existing users/roles).
6. **Cache Optimization:**
   - `php artisan optimize:clear && php artisan config:cache && php artisan route:cache && php artisan view:cache`
7. **Hostinger Cron Jobs (hPanel → Advanced → Cron Jobs):**
   - **Scheduler (every minute):** `* * * * * cd /home/USER/domains/DOMAIN/public_html && /usr/bin/php artisan schedule:run >> /dev/null 2>&1`
   - **Queue Worker (every minute, shared-hosting safe):** `* * * * * cd /home/USER/domains/DOMAIN/public_html && /usr/bin/php artisan queue:work --stop-when-empty --max-time=50 >> /dev/null 2>&1`

---

## Option 2: Hostinger VPS (SSH + Supervisor)

1. Point Nginx/Apache virtual host document root directly to `/var/www/rdh-academy/public`.
2. Install PHP 8.2+ with `php-fpm`, `php-mysql`, `php-mbstring`, `php-xml`, `php-curl`, `php-zip`, `php-bcmath`, `php-intl`.
3. Follow steps 3–6 above (`deploy.sh` or `.github/workflows/deploy.yml`).
4. Configure **Supervisor** (`/etc/supervisor/conf.d/rdh-worker.conf`) to keep `php artisan queue:work --sleep=3 --tries=3` running continuously, plus system cron for `php artisan schedule:run`.
