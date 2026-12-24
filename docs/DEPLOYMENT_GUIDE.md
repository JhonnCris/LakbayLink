# LakbayLink — Deployment Guide (Render + MonsterASP PostgreSQL 18 + Mailjet + GitHub)

> **Target Cost:** **₱0/month** during initial MVP using verified free tiers.
> **Repository:** `https://github.com/JhonnCris/LakbayLink.git`

## 1. Hosting Compatibility Matrix (Verified Dec 2026)

| Service | Free-Tier Limits | Operational Impact on LakbayLink |
|---|---|---|
| **Render** (Laravel Web) | 750 instance hrs/mo, 512 MB RAM, sleeps after 15 min idle (~30–60s cold start), ephemeral disk, **no free background workers or cron** | Use `QUEUE_CONNECTION=sync`, `SESSION_DRIVER=database`, `CACHE_STORE=database`. Do **not** store uploads or SQLite on local disk. |
| **MonsterASP** (PostgreSQL 18) | 1 free **PostgreSQL 18** DB, **1 GB storage** (strict), EU datacenter, archives after 6 mo inactivity | Independent DB from IskoLink. Connect via `DB_CONNECTION=pgsql`, `DB_SSLMODE=require`. Monitor size well under 1 GB. |
| **Mailjet** (Transactional Email) | **6,000 emails/mo**, strict **200/day cap**, SMTP Relay & API | Separate LakbayLink sender identity. Configure SPF & DKIM DNS records once custom domain is added. |
| **GitHub Actions** (CI / Cron) | Free CI minutes on public/standard repos | Runs `.github/workflows/ci.yml` on push/PR (`php vendor/bin/phpunit`). Can optionally trigger scheduled maintenance outside Render. |

## 2. Local Environment Cutover (PostgreSQL 18)
1. Open `C:\xampp\php\php.ini` and uncomment:
   - Line 934: `extension=intl`
   - Line 947: `extension=pdo_pgsql`
   - Line 949: `extension=pgsql`
2. Start the local PostgreSQL 18 service (`psql (PostgreSQL) 18.6` is already installed) and create an isolated database `lakbaylink_dev`.
3. Update `.env` (`DB_CONNECTION=pgsql`, `DB_DATABASE=lakbaylink_dev`, host/port/user/password).
4. Run `php artisan migrate && php artisan db:seed`.

## 3. Clean Production Deployment Steps (When Owner Authorizes)
1. Push repository to `https://github.com/JhonnCris/LakbayLink.git` (verify `.env` is ignored by `.gitignore` — never commit secrets).
2. Create an independent **MonsterASP PostgreSQL 18** database (do **not** reuse IskoLink credentials).
3. Create a **Render** Web Service connected to GitHub with `.env.production.example` values and a fresh `APP_KEY` (`php artisan key:generate --show`).
4. Build & start commands:
   - Build: `composer install --no-dev --optimize-autoloader && npm ci && npm run build`
   - Migrate & base seed (skips demo data automatically in `production`): `php artisan migrate --force && php artisan db:seed --force`
5. Provision the owner admin account securely:
   `php artisan lakbay:create-admin owner@yourdomain.com "Owner Name"`
6. Log in, visit `/admin/security`, enroll **TOTP MFA**, and store the 8 recovery codes offline.
7. Register permitted official sources in `/admin/sources`, run collection, review candidates in `/admin/queue`, and publish verified listings.
