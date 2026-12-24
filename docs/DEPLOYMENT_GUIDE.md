# LakbayLink — Deployment Guide (Render + Neon PostgreSQL + Mailjet + GitHub)

> **Target Cost:** **₱0/month** during initial MVP using verified free tiers.
> **Repository:** `https://github.com/JhonnCris/LakbayLink.git`
> **Neon Project:** `gentle-scene-12341909` (`org-noisy-scene-05412837`, AWS Singapore)

## 1. Hosting Compatibility Matrix (Verified Dec 2026)

| Service | Free-Tier Limits | Operational Impact on LakbayLink |
|---|---|---|
| **Render** (Docker Web Service) | 750 instance hrs/mo, 512 MB RAM, sleeps after 15 min idle (~30–60s cold start), ephemeral disk, **no free background workers or cron** | Region: `singapore`, `autoDeploy: false`, `QUEUE_CONNECTION=sync`, `SESSION_DRIVER=database`, `CACHE_STORE=database`. Trusted proxies (`*`) enabled in `bootstrap/app.php`. Never store permanent uploads on container disk. |
| **Neon** (PostgreSQL 18.7) | **1 GB storage**, **100 CU-hrs/mo**, **5 GB/mo public egress**, scale-to-zero after 5 min idle | **Initialized & verified:** TLS 1.3 (`verify-full`, `TLS_AES_256_GCM_SHA384`), 13/13 migrations, 53 tables, 52 FKs, 23 uniques, **67** real `draft` candidates, **0** demo data, `10.38 MB` used. Use **DIRECT** endpoint for migrations (`scripts/init-neon.ps1`); no artificial keep-alive traffic. |
| **Mailjet** (Transactional Email) | **6,000 emails/mo**, strict **200/day cap**, [Send API v3.1](https://dev.mailjet.com/docs/email-api/send-api-v31/send-basic-email) over HTTPS | Separate LakbayLink sender identity (independent of IskoLink). Configure SPF & DKIM DNS records once domain/sender is verified. |
| **GitHub Actions** (CI / Cron) | Free CI minutes on public/standard repos | Runs `.github/workflows/ci.yml` on push/PR (`php vendor/bin/phpunit`). |

## 2. Local Environment Cutover (PostgreSQL 18)
- `C:\xampp\php\php.ini` already has `curl`, `intl`, `pdo_pgsql`, `pgsql`, `curl.cainfo`, and `openssl.cafile` configured (backup at `C:\xampp\php\php.ini.bak.lakbaylink`).
- Local development (`lakbaylink_dev`) and isolated testing (`lakbaylink_test`) run via `lakbaylink_role`.

## 3. Render Staging & Deployment Steps
1. Open [Render Dashboard](https://dashboard.render.com) → **New +** → **Blueprint** (or **Web Service**), connect `https://github.com/JhonnCris/LakbayLink`, select `render.yaml` (`region: singapore`, `plan: free`, `runtime: docker`, `autoDeploy: false`, health check `/up`).
2. Enter the secret environment variables in Render Dashboard (never commit to Git):
   - `APP_KEY`: output of `php artisan key:generate --show` (fresh key, distinct from local/IskoLink)
   - `APP_URL`: your Render staging URL (`https://lakbaylink.onrender.com` or assigned URL)
   - `DB_URL`: your Neon connection URI (`?sslmode=verify-full&channel_binding=require`)
   - `MAIL_USERNAME`, `MAIL_PASSWORD`, `MAIL_FROM_ADDRESS`: Mailjet API key, matching secret and verified sender address, respectively
3. Provision the owner admin account securely inside Render Shell (never hardcode passwords):
   ```sh
   php artisan lakbay:create-admin owner@yourdomain.com "LakbayLink Owner"
   ```
4. Sign in, open `/admin/security`, enroll **TOTP MFA**, and store the 8 recovery codes offline.
5. Review the **67** staged `draft` Davao/Samal candidates in `/admin/queue`, attach authorized photography, and publish verified listings only when ready.

## Transactional email checks

[Render Free blocks SMTP port 587](https://render.com/changelog/free-web-services-will-no-longer-allow-outbound-traffic-to-smtp-ports). Confirm the Blueprint reads MAIL_MAILER=mailjet and MAIL_FROM_NAME=LakbayLink before deployment. Keep the three manual values in Render secrets. Prefer the free secondary Mailjet key, validate the domain under that key and never reset a shared key.

Publish Mailjet’s ownership TXT and DKIM records exactly as issued. Use one SPF record (`v=spf1 include:spf.mailjet.com ~all` for Mailjet alone) and start with `v=DMARC1; p=none; adkim=s; aspf=s` at _dmarc. Confirm public DNS and Mailjet authentication before sending.

For local SMTP only, use MAIL_MAILER=smtp, MAIL_SCHEME=smtp, MAIL_HOST=in-v3.mailjet.com and MAIL_PORT=587 with the same sender and credentials. Leave MAIL_URL unset. Symfony requires STARTTLS for this host.

After deployment, use an isolated inbox to check registration, resend and recovery. Confirm the HTTPS host, signed links, sender, inbox placement and SPF, DKIM and DMARC results in received headers. Provider acceptance alone does not verify delivery.
