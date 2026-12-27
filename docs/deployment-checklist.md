# RDH Academy — Production Deployment Checklist

**Target Environment:** Hostinger (via `.github/workflows/deploy.yml` / `deploy.sh`)  
**Source Branch:** `feature/admin-rbac-upgrade` → `main` (only after explicit approval)

---

## Pre-Deployment Steps
1. **Review & Merge:** Merge `feature/admin-rbac-upgrade` into `main` only after stakeholder approval.
2. **Committed Assets:** Verify `public/build/` is committed (Hostinger workflow runs `composer install`, not `npm run build`).
3. **Database Backup:** Take a manual backup of the production database before running migrations.

## Post-Merge Server Commands (Automatic via GitHub Action + Manual Seeder)
1. `git pull origin main`
2. `composer install --no-dev --optimize-autoloader --no-interaction`
3. `php artisan migrate --force` (applies the 4 new incremental migrations safely without dropping existing data)
4. **Seed New Roles & Granular Permissions:**
   - Run `php artisan db:seed --force` (or a targeted RBAC seeder) so the 10 new staff roles and 45+ granular permissions exist in production. Existing user role assignments are preserved via `updateOrCreate`.
5. `php artisan optimize:clear`
6. `php artisan config:cache && php artisan route:cache && php artisan view:cache`

## Optional External Integrations
- Configure Laravel scheduler cron (`* * * * * php artisan schedule:run`) on Hostinger so `payments:reconcile-eps` runs every 5 minutes and queued jobs (`queue:work`) process `DispatchCommunicationJob`.
- Add SMS/WhatsApp provider credentials in Admin → Content & Settings when ready to activate external messaging.
