# LakbayLink — Production Readiness & Deployment Guide

> **Status:** Ready for Local Staging & Owner Review — **Public deployment NOT authorized yet.**

## 1. Zero-Cost / Low-Cost Hosting Considerations
- **Target Architecture:** Laravel 13 + PostgreSQL 18 + Vite static assets.
- **Free/Low-Cost Caveat:** Many free-tier PHP hosts lack persistent queue workers and minute-level cron. Because `SourceCollectionService` runs synchronously per-source and `routes/console.php` uses weekly/daily commands with `withoutOverlapping()`, an external free scheduler (e.g., GitHub Actions cron or Cron-job.org hitting a protected hook) can run maintenance without paid workers.
- **Mandatory Operating Cost Target:** **₱0/month** during initial MVP using local/free-tier resources (paid SMTP, managed PostgreSQL, or custom domain only if owner approves later).

## 2. Clean Production Initialization Steps
1. Set `.env` with `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL=https://...`, `SESSION_SECURE_COOKIE=true`, and PostgreSQL 18 credentials (`DB_CONNECTION=pgsql`).
2. Enable PHP extensions permanently in `php.ini`: `pdo_pgsql`, `pgsql`, `intl`.
3. Install dependencies & build assets: `composer install --no-dev --optimize-autoloader && npm ci && npm run build`.
4. Run migrations & base taxonomy seed (automatically skips `DemoCatalogSeeder` in `production`):
   `php artisan migrate --force && php artisan db:seed --force`
5. Provision the owner administrator securely (no hardcoded password):
   `php artisan lakbay:create-admin owner@yourdomain.com "Owner Name"`
6. Sign in, open `/admin/security`, enroll TOTP MFA, and store the 8 recovery codes offline.
7. Register permitted official tourism sources under `/admin/sources`, run collection, review candidates in `/admin/queue`, and approve verified records.
8. Configure external SMTP for tourist email verification and password reset emails (currently defaults to `log` driver locally).
