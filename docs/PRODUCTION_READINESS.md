# LakbayLink — Production Readiness & Deployment Guide

Production readiness remains unverified. The infrastructure notes below describe earlier work. Recheck provider availability, isolation, backup recovery and the ₱0 monthly limit under [Batches 8 and 9](finalization/04_ACCEPTANCE.md) before relying on these arrangements.

## Historical assessment

> **Status:** Neon DB Initialized & Verified · Ready for Restricted Render Staging — **Public activation NOT authorized yet.**

## 1. Zero-Cost / Low-Cost Hosting Considerations
- **Target Architecture:** Laravel 13 + Neon PostgreSQL 18.7 (AWS Singapore) + Render Docker Web Service (Singapore, Free Tier) + Mailjet Free Tier + Vite static assets.
- **Free/Low-Cost Caveat:** Render's free tier has ephemeral filesystem storage, sleeps after 15 min idle, and lacks persistent queue workers/cron. Use `QUEUE_CONNECTION=sync`, `SESSION_DRIVER=database`, `CACHE_STORE=database`, and avoid storing permanent destination images on container disk. Because Neon suspends compute after 5 min idle (100 CU-hr/mo cap), do **not** run artificial keep-alive pings.
- **Mandatory Operating Cost Target:** **₱0/month** during initial MVP (Render Free + Neon Free + Mailjet Free + GitHub).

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
