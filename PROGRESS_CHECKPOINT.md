# LakbayLink — Progress Checkpoint

**Paused by owner. Email and deployment readiness are incomplete.** Read [the agent handoff](docs/AGENT_HANDOFF.md) before resuming. This summary supersedes older completion, SMTP and testing statements below and in prior reports.

## Latest verified baseline

- Branch `main`. Last email implementation pushed at `1d467b0a09b101d54d1e38757d38ab142588de45`. Laravel 13, visitor analytics and resource monitoring are implemented.
- Local SQLite tests use in-memory SQLite (`phpunit.xml`). Local PostgreSQL uses `lakbaylink_dev` and isolated `lakbaylink_test` (`phpunit.pgsql.xml`). Preserve local settings.
- Prior Neon production database acceptance in `docs/FINAL_ACCEPTANCE_REPORT.md` and `docs/DEPLOYMENT_GUIDE.md` recorded 13 applied migrations, 53 tables, 67 real tourism drafts, zero published real destinations and no demo data. The repository contains 13 migrations. No live database recheck during this checkpoint.
- Last regression runs after the email changes passed **61 tests with 368 assertions on each engine**. These supersede the earlier 58/338 results. Mailjet API responses were simulated. No tests were rerun for this documentation update.
- Mailjet HTTPS transport implemented for Render Free. Local SMTP STARTTLS handshake passed without authentication. Live sending, credentials and sender authentication remain pending.
- Owner reports a partially filled, unsubmitted Render Blueprint. Mandatory monthly cost remains **₱0**. FreeDNS work is suspended. Evaluate alternatives first.

## Historical milestones

---

## Completed
- [x] **Batches 0–6 Complete:** Concept D visual direction, Laravel 13.49.0 modular monolith, 9 additive BCNF migrations, 8-category discovery, EN/FIL/BIS adaptive weighted recommendation engine, exact-centavo trip planner, sharing/print, SSRF-safe tourism collection pipeline, proposed updates workflow, immutable audit logs, and RFC 6238 TOTP MFA.
- [x] **MFA Login Challenge & Replay Prevention (`EnsureAdminRole`, `AdminController`):** Admins with `mfa_enabled = true` are redirected to `/admin/mfa-challenge` until verified; recovery codes are single-use and removed on consumption. Fixed session flash ordering in `SourceCollectionAndMfaTest` and verified with full suite (`php vendor/bin/phpunit --colors=never` → **Exit 0 · 49/49 passed · 268 assertions · 2.01s**).
- [x] **Hosting & CI Prepared:** Verified Render, MonsterASP (PostgreSQL 18), Mailjet limits (`₱0/mo` MVP target); added `.env.production.example` and `.github/workflows/ci.yml`.
- [x] **Documentation Suite Complete:** `DEPLOYMENT_GUIDE.md`, `LEGAL_AND_PRIVACY.md`, `REAL_DESTINATION_CATALOG_REPORT.md`, `FINAL_ACCEPTANCE_REPORT.md`, `FINAL_SYSTEM_AUDIT.md`, `DEFECT_REGISTER.md`, `RECOMMENDATION_EVALUATION.md`, `SECURITY_AUDIT.md`, `PRODUCTION_READINESS.md`.
- [x] **PHP Extension Audit:** Confirmed `C:\xampp\php\php.ini` lines `934` (`intl`), `947` (`pdo_pgsql`), `949` (`pgsql`) are currently commented out; `PostgreSQL 18.6` (`psql.exe`) is installed locally.

- [x] **Local PHP Extensions & TLS CA Bundle Enabled (`C:\xampp\php\php.ini`):** Backup at `C:\xampp\php\php.ini.bak.lakbaylink`; enabled `curl` (`8.23.0`), `intl`, `pdo_pgsql`, `pgsql`; configured `curl.cainfo` and `openssl.cafile` to `C:\xampp\apache\bin\curl-ca-bundle.crt` (verified `http_code: 200`, `ssl_verify_result: 0`).
- [x] **Fail-Closed SSRF & DNS-Rebinding Hardening (`SafeUrlValidator`, `SourceCollectionService`, `SecurityHeadersMiddleware`):** Requires `ext-curl` + `\CURLOPT_RESOLVE` IP pinning (no unpinned fallback), validates all IPv4/IPv6 DNS records before connection, disables redirects, enforces `5s`/`10s` timeouts, aborts >`1.5 MB` mid-transfer via Guzzle `progress` callback, filters generic `WebSite`/`CollectionPage`/`Organization` Schema.org types, and emits conditional HSTS. Verified by `php vendor/bin/phpunit --colors=never` → **Exit 0 · 53/53 passed · 298 assertions · 2.16s** and live fetch against `https://tourism.davaocity.gov.ph` (`job_id: 6`, `status: completed`).
- [x] **Expanded & Reconciled Real Catalog (67 Unique Real Candidates):** Updated `database/seeders/data/real_davao_samal_candidates.json` with **67 unique real Davao City & Samal Island destinations** (`beaches: 15`, `dining: 10`, `cafes: 10`, `hotels: 10`, `nature: 9`, `culture: 7`, `recreation: 6`; sum = **`67`**, `0` real published, **`67` `draft`** rows awaiting owner review). Removed generic HTML `<title>` row `id: 37` (`"Davao City Tourism Website"`) and added portal-title noise filtering (re-check of `https://tourism.davaocity.gov.ph` returned `discovered: 0`).
- [x] **Production Assets Built:** `npm run build` passed (`561ms`). `lakbay:create-admin --help` verified.

- [x] **Visitor Analytics & Free-Tier Resource Monitoring (`2026_12_25_000010`, `VisitorAnalyticsService`, `ResourceMonitoringService`, `TrackVisitorMiddleware`, `AnalyticsAndResourcesController`):** Implemented privacy-first analytics (no raw IPs, HMAC cookie hash, PII search scrubbing, bot/admin/health exclusion, `Asia/Manila` reporting, date-range presets, demand intelligence, CSV export, daily 90-day retention prune) and honest free-tier resource monitoring (Render, MonsterASP PostgreSQL 18, Mailjet, GitHub, LakbayLink app; `70/85/95/100%` warning thresholds, configurable quotas, daily snapshots). Grouped admin sidebar navigation under Overview / Tourism Management / System Operations. Verified by `php vendor/bin/phpunit --colors=never` → **Exit 0 · 58/58 passed · 335 assertions · 2.56s** and `npm run build` (`490ms`).
- [x] **Administrative Monitoring Acceptance Verified:** Confirmed GitHub sync (`f163133`), added sensitive URL exclusions (`/login`, `/register`, `/forgot-password`, `/reset-password`, `/email/verify`, `/account`, `/shared/`), fixed 5 missing `aria-label` attributes on `/admin/resources` `plan_name` inputs caught by Playwright, verified `php vendor/bin/phpunit --colors=never` (**Exit 0 · 58/58 passed · 338 assertions**) and `node tests/playwright/verify-monitoring.mjs` (**27/27 viewports · 0 overflow · 3/3 A11y audits · 0 issues**; desktop & mobile screenshots saved under `tests/playwright/screenshots/monitoring-*.png`).

- [x] **PostgreSQL 18 Local Integration COMPLETE:** Connected Laravel to `PostgreSQL 18.6` (`lakbaylink_dev` as `lakbaylink_role`); applied all **13 migrations** (`53` tables); transferred all **67 real Davao/Samal `draft` candidates** (`0` duplicates, `0` published real, `12` isolated demo records); verified `pg_database_size()` (`10.83 MB`), connections (`1`), and top table sizes in `ResourceMonitoringService`.
- [x] **Dual-Engine PHPUnit Suites Passed:** SQLite (`phpunit.xml`) → **Exit 0 · 58/58 passed · 338 assertions · 5.71s** · PostgreSQL 18 (`phpunit.pgsql.xml` on `lakbaylink_test`) → **Exit 0 · 58/58 passed · 338 assertions · 13.83s**.

- [x] **Switched Hosted DB Target to Neon PostgreSQL:** Retired MonsterASP from active configs (`render.yaml`, `.env.production.example`, `ResourceMonitoringService`); updated monitoring to Neon Free Plan (`1 GB` storage, `100 CU-hrs/mo`, `5 GB/mo` egress, scale-to-zero after 5 min idle; project `gentle-scene-12341909`, org `org-noisy-scene-05412837`). Created fail-closed TLS init script `scripts/init-neon.ps1`. Kept `scripts/init-monsterasp.ps1` and `scripts/diagnose-monsterasp.ps1` solely as historical diagnostics.

- [x] **Neon Hosted PostgreSQL Initialized (`neondb`, AWS Singapore):** Verified PostgreSQL `18.7`, TLS 1.3 (`verify-full`, `TLS_AES_256_GCM_SHA384`), 13/13 migrations, **53** tables, **52** FKs, **23** unique constraints, **67** real `draft` candidates, **0** demo data, **0** users, `10.38 MB` size, 2 active connections, and 8 monitoring metrics recorded. Local `.env` unchanged.
- [x] **Render & Proxy Readiness:** Added `.dockerignore` (excludes `.env`, SQLite, tests, `.git`), `trustProxies(at: '*')` in `bootstrap/app.php`, and updated `render.yaml` (`region: singapore`, `DB_SSLMODE=verify-full`, `autoDeploy: false`). Verified `php artisan config:cache`, `route:cache`, and `view:cache` locally. (Docker CLI `29.10.1` present, but Docker Desktop daemon not running locally.)

## Pending Owner Actions (External / System-Level)
1. Keep the Render Blueprint unsubmitted until the email blockers and pre-deployment checks in the handoff are resolved and the owner explicitly authorizes deployment. Steps 2 and 3 apply only after authorized deployment.
2. Run `php artisan lakbay:create-admin <email>` in Render Shell, enroll TOTP MFA at `/admin/security`, review staged **67** `draft` candidates in `/admin/queue`, attach authorized photography, and confirm legal contact details.
3. Run hosted staging smoke checks and manual screen-reader / physical-device accessibility verification before authorizing public activation.
