# LakbayLink — Final Acceptance Report

## Local acceptance for deployment preparation, 2026-12-26

The C16 build passed the local regression gate. This permits local Batch 8 preparation. Public launch, external changes and live acceptance remain gated by [the owner requirements](finalization/04_ACCEPTANCE.md).

| Area | Evidence and limits |
| --- | --- |
| Data | PostgreSQL 18 validated both range constraints and reported no pending migrations. The isolated test reversed and reapplied the migration. The [catalog report](REAL_DESTINATION_CATALOG_REPORT.md) records actual imports, 127 published listings across all eight categories, 27 drafts, two archived and the Pearl Farm dispute. Missing fields and unresolved sources remain research work. |
| Tests | At fe205a3, PostgreSQL passed 120 tests with 909 assertions. SQLite passed 118 with 894 assertions, skipping PostgreSQL locks and constraints. Pint and the Vite build passed. Syntax checks are limited to parsing. No whole-program type analysis was performed. |
| Product | [Traceability](REQUIREMENTS_TRACEABILITY_MATRIX.md) covers discovery, bookmarks, review and trips. Tests exercise category and budget constraints, multilingual interpretation, unknown prices, trip ownership, private printing, sharing and revocation. Chromium confirmed draft retention after interrupted requests before and after server commit. |
| Browser | Isolated SQLite fixtures and blocked external requests. Tested 360, 768 and 1440 pixel layouts, map fallback, control names, keyboard actions and sampled opaque text contrast. Home, Explore and My Trips loaded in 98–104 ms in one 1440 pixel loopback run. These measurements exclude external requests and production latency. Screen readers, physical devices and image background contrast remain unverified. |
| Security and operations | Local tests cover role and MFA enforcement, source filtering, publication controls and simulated mail outages. Four scheduled tasks are registered. No live email, hosted scheduler, remote backup, DNS or HTTPS results are claimed. |

C17 added atomic source staging and nonzero exit status on collection failure. PostgreSQL passed 121 tests (917 assertions). SQLite passed 119 (902 assertions), with two PostgreSQL skips. After adjusting the audit role, all nine source and MFA tests passed again on each database (73 assertions each). See [production readiness](PRODUCTION_READINESS.md) for the offline image and restore results.

Use the [checkpoint](../PROGRESS_CHECKPOINT.md) for later changes. Resolve any failed production prerequisite before activation.

## Historical assessment

> **Date:** 2026-12-24
> **Status:** Ready for Local Cutover & Owner Authorization (Public production activation **NOT** yet performed)
> **Repository:** `https://github.com/JhonnCris/LakbayLink.git`

## 1. Consolidated Requirements Summary
| Area | Status | Evidence |
|---|---|---|
| **Concept D UI & Design System** | **Passed** | Tailwind v4 `@theme`, Phosphor Regular/Fill icons, `Newsreader` + `Plus Jakarta Sans`, `prefers-reduced-motion` |
| **8-Category Catalog & Provenance** | **Passed** | BCNF migrations (`000001`–`000009`), multi-category pivot, `confirmation_status`, demo seeder guarded in `production` |
| **Search & Adaptive Recommendation Engine** | **Passed** | EN/FIL/BIS interpreter, 8 weight profiles, unit-safe `BudgetEvaluator`, `0%` violations, `Recall@3 = 1.0`, 500+ bench `<500ms` |
| **Trip Organization & Exact-Centavo Budgeting** | **Passed** | Auth, email verification, password reset, saved places + guest merge, itinerary timeline, sharing (`noindex` + revoke), print |
| **Admin Portal, SSRF-Safe Collection & TOTP MFA** | **Passed** | RBAC, `EnsureAdminRole` MFA challenge gate, recovery-code replay prevention, `SourceCollectionService` fail-closed `CURLOPT_RESOLVE` pinning, `/admin/updates`, audit logs |
| **Visitor Analytics & Free-Tier Resource Monitoring** | **Passed** | Privacy-first analytics (`Asia/Manila`, no raw IPs, sensitive auth/share URL exclusions, PII redaction, CSV export, 90-day prune) + resource monitoring (`70/85/95/100%` thresholds, editable quotas, honest `unavailable` provider metrics); `php vendor/bin/phpunit --colors=never` → **Exit 0 · 58/58 passed · 338 assertions · 5.68s**; Playwright `verify-monitoring.mjs` → **27/27 viewports (0 overflow), 3/3 A11y audits (0 issues)** |
| **Responsive & Automated Accessibility** | **Passed (Automated)** | Playwright `320`–`1920` px (`0` overflow), `7/7` A11y route audits (`0` issues); manual screen-reader check pending |
| **Hosting & Free-Tier Sustainability** | **Evaluated** | Render (750 hrs/mo, 15m sleep, Singapore, no free workers) + Neon (PostgreSQL 18.7, 1 GB, 100 CU-hrs/mo, 5 GB egress) + Mailjet (6k/mo, 200/day) = **₱0/mo** |
| **PostgreSQL 18 Local Integration** | **Passed** | `PostgreSQL 18.6` (`lakbaylink_dev` & `lakbaylink_test`, `lakbaylink_role`); 13/13 migrations applied (`53` tables); **67/67** real `draft` candidates transferred (`0` duplicates); `pg_database_size()` = `10.83 MB` |
| **Neon Hosted PostgreSQL Integration** | **Passed** | `PostgreSQL 18.7` (AWS Singapore, `neondb`), TLS 1.3 (`verify-full`, `TLS_AES_256_GCM_SHA384`), 13/13 migrations, **53** tables, **52** FKs, **23** uniques, **67/67** real `draft` candidates, **0** demo data, **0** users, `10.38 MB` used (`1024 MB` cap), 8 monitoring metrics recorded |
| **Render & Docker Preparation** | **Prepared (Build Unverified Locally)** | `Dockerfile`, `.dockerignore`, `render.yaml` (`singapore`, `free`, `autoDeploy: false`, `DB_SSLMODE=verify-full`), `trustProxies('*')`, `config/route/view:cache` passed locally; Docker Desktop daemon not running locally (`docker build` pending) |
| **Dual-Engine Automated Testing** | **Passed** | SQLite: `58/58 passed · 338 assertions · 4.43s` · Local PostgreSQL 18.6: `58/58 passed · 338 assertions` |
| **Real External Catalog & Live SMTP** | **Pending Owner Action** | Live fetch verified against `tourism.davaocity.gov.ph`; 67 real candidates staged as `draft`; register Mailjet SMTP keys & review `/admin/queue` |

## 2. Final Owner Decisions Required Before Going Live
1. Deploy **Render** Blueprint (`render.yaml`, Singapore, Free plan, `autoDeploy: false`) using your Neon `DB_URL`, a fresh `APP_KEY` (`php artisan key:generate --show`), and **Mailjet** SMTP credentials (`in-v3.mailjet.com:587`).
2. Provision the owner admin account in Render Shell via `php artisan lakbay:create-admin`, enroll TOTP MFA at `/admin/security`, and store the 8 recovery codes offline.
3. Review the **67** staged `draft` Davao/Samal candidates in `/admin/queue`, register additional permitted sources in `/admin/sources`, and attach authorized establishment photography.
4. Confirm legal identity, operator contact email, and final review of `docs/LEGAL_AND_PRIVACY.md`.
5. Complete hosted staging smoke checks and manual screen-reader / physical-device accessibility testing before authorizing public activation.
