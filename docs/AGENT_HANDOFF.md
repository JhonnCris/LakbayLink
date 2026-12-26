# LakbayLink development handoff

## Route guidance

Leaflet displays routes calculated locally by `resources/js/route-worker.js`. The compressed [road graph](../resources/roads.bin) and [location data](../resources/map-locations.json) are derived from © [OpenStreetMap contributors](https://www.openstreetmap.org/copyright) under [ODbL 1.0](https://opendatacommons.org/licenses/odbl/1-0/). Preserve attribution and download access. No routing server or keys are required.

For a refresh, use the regional Overpass query in `scripts/build-road-network.py` once. Keep raw JSON outside Git, run `python scripts/build-road-network.py <snapshot.json>`, then `node --test tests/Unit/road-network.test.mjs` and rebuild with Vite. Recheck paths, access and turn rules before publishing. Do not fetch road data from Overpass per visitor.

The snapshot covers part of Davao and Samal. It excludes ferries and cannot detect current closures. Distances follow the road network and exclude the displayed gaps to pins. Estimates use road-class speeds capped by numeric speed limits and walking speeds of 4.5 km/h or 2 km/h on stairs. No precise starting point is stored. Use the existing address lookup when a place lacks a reliable pin.

## Interactive map integration

Render serves `2429ab8` on the existing public guest domain. Both earlier pre-map checkpoints below are historical. No migration or repeat deployment is needed. Check the acceptance report for live evidence. Test native Android Back, TalkBack and handoff to Maps when a device is available.

The map preview below is implemented. The bottom sheet and desktop panel share `resources/js/destination-map.js` and a native dialog. A new reviewed catalog pin can supersede the supplemental location. Match changes to the name or address manually before updating the identity hash in [map-locations.json](../resources/map-locations.json). The 2026-12-26 snapshot records OSM feature IDs and labels building and venue centers as approximate. No inference from city centers. Keep disputed records off the map.

Use [OSM standard tiles](https://operations.osmfoundation.org/policies/tiles/) on demand with visible credit, browser caching and the origin referrer. No bulk loads, offline packs or uptime guarantee. External Google Maps handles routes. Preserve browse mode, staff MFA and the existing production host. No catalog reimport is needed.

## Resume at the map preview

The owner paused before implementation of the in-page preview. The existing directions link in `components/place-directions.blade.php` is the fallback. Reuse Explore’s lazy Leaflet loader and attributed OpenStreetMap tiles for a shared accessible dialog. Show the name, address, trusted marker where available, Back and Open in Google Maps. Keep the external link separate and request no location permission. Exclude disputed coordinates. Only 19 of 127 real published listings have verified coordinate pairs in the local catalog.

Test the button, Escape, browser and Android Back with search, filters, page, scroll, gallery, focus and guest trips preserved. Cover missing coordinates, unavailable tiles and gallery controls. Check CI and scan before deployment. Render last showed `f5c9a58`. Preserve unrelated working changes and the existing guest release settings.

## C21 guest release on the LakbayLink domain · 27 December 2026

Use https://lakbaylink.ddnsfree.com and staff-only /login. Render serves `f5c9a58` in browse mode. Never import the catalog again to update the photos. The hosted review manifest has already been applied. Keep credited assets in any rollback build. Check the 106 photo notes in Admin → Photography. Match destination identity and reuse terms independently. Do not replace the disputed Pearl Farm information with editorial copy.

The schedule fired automatically on Saturday, 26 December UTC. Same-day completion markers prevented duplicate task entries. Check Sunday after 09:57 UTC for the four daily completions plus collect-sources, correlating the GitHub event with Operations. Leave proposals pending review. Keep public account features paused pending reliable delivery and account acceptance. Device testing is pending and backups remain owner-deferred.

## C21 public browsing release 180fea7

The existing Render service is public for browsing only. The older staging instructions below are historical. Keep `LAKBAY_ACCESS=browse`, HTTPS, the dedicated secure session cookie and staff MFA. Do not use unrestricted accounts until email and account acceptance pass. Keep the test administrator separate from permanent production staff. Never import test accounts into another service.

The workflow began on 26 December 2026 at 09:51 UTC. The first check after the 09:57 UTC slot showed no scheduled event. Next, correlate the first automatic maintenance run with Operations. The daily trigger is 09:57 UTC (17:57 Manila). Sunday adds collection. Check the scheduler if another slot passes without an event. A manual dispatch cannot prove the trigger ran. One operator job left three proposals for independent review. Do not publish them automatically. The owner postponed email work and backups. When email work resumes, address Gmail 550 5.7.1 before any new sends. Require actual receipt and link checks. Retain the existing DNS records.

## C21 operator monitoring and email acceptance 8f3b312

Do not recreate DNS or resend rejected messages. The dedicated Dynu domain remains authenticated in the staging Mailjet subaccount. Gmail rejected all three tests. Prior staging sender restored on Render. Obtain Mailjet deliverability review before further testing. Check for a GitHub schedule event after 09:57 UTC, correlate Operations and verify Sunday source jobs. Leave the three Discovery Samal proposals pending independent review. Do not ingest Malagos under its shorter name without resolving the existing combined listing. Android and exact image digest remain pending. Backup and recovery deferred.

## C21 research retry checkpoint 24a39ba

Resume with Dynu Control Panel > DDNS Services. Owner supplied signed-in screenshot. Confirm visible browser profile, choose an isolated free hostname with no personal IP published, authenticate only the staging Mailjet sender and retest Gmail. No DNS or sender changes yet. Automatic schedule unverified (manual 51930820424 only). Keep weekly collection disabled until an eligible feed and constrained grants are verified. Discovery Samal repeats Hotel without address. Malagos Resort has Davao City evidence but the name differs from the existing combined resort and museum listing. Resolve identity before ingestion. Android unavailable. Recovery deferred.

## C21 Explore release e22921c

Continue from e22921c. Obtain independent DNS control before changing Mailjet. The existing ClouDNS free zone is occupied and FreeDNS had no abrdns.com match. No separate allocation confirmed. Verify Gmail placement for verification, reset and isolated approval after alignment. Check for a real schedule event and correlate Operations. Only manual run 51930820424 observed despite active workflow and enabled variable. Weekly collection remains disabled pending a supported feed, scoped permissions and retry verification. Physical Android unavailable on recheck. Recovery deferred.

## C21 restricted runtime 24c3aba

Keep 24c3aba restricted. Check for a schedule event after the 09:57 UTC timer and match Actions with Operations. Only manual dispatch 51930820424 observed, with four prior completions and duplicate skips. Weekly research remains required but disabled pending a supported feed, scoped writes and safe partial retries. Preserve administrative review and owner protections. Do not publish synthetic listings on the shared catalog. Hosted approval mail needs an isolated fixture. Backup and recovery deferred.

## C21 restricted release 6399074

Keep 6399074 restricted. Verify the next schedule event in Actions and match its UTC completion with Operations. The daily timer was enabled, but no schedule event appeared by 10:07 UTC for the 09:57 slot. Hosted dispatch 51930820424 passed. Do not count dispatch as cron. Keep collection disabled until there is a suitable feed and a separately reviewed authorization path. Recheck package advisories before release. Physical Android unavailable. No restore exercise or public activation authorized.

## C21 maintenance and release evidence

Keep staging restricted. GitHub environment staging-maintenance accepts main only. Disable the daily job by setting the repository variable LAKBAY_MAINTENANCE to disabled. Do not rerun the native scheduler in parallel. The initial manual snapshot included runner log size, which must be excluded from Render reporting. 1ebed0b excludes that measurement. Weekly collection remains disabled. The single configured source homepage returned HTTP 200 with CollectionPage and site navigation metadata. No destination items were evident in the structured data. The maintenance role has no source write permissions. Do not repeat the synthetic approval against live catalog data.

## C21 restricted admin rollout

18b2794 is live and restricted. Migration applied. Skip the candidate deployment steps below. Next resolve protected scheduler access, source eligibility and partial retry safety. Preserve the staging gate. Outstanding checks include hosted synthetic approval, email placement, security, performance and Android. Backup and recovery deferred.

## C21 admin and public access candidate

Verify CI, check migration state, apply only the additive users.suspended_at migration and deploy the matching revision to existing restricted staging. Check Basic access, database-backed pages, admin MFA, accounts and catalog digests. Keep hosted scheduling disabled until credentials, retries and source permissions are verified. Backup and recovery deferred by owner.

## C21 restricted rollout and maintenance rehearsal

Render runs ae54bbc. Do not repeat that rollout. The next commit adds the external maintenance command only. Rehearse a protected trigger with isolated data before granting access to staging. Verify source eligibility and per-source recovery before weekly collection. Continue performance, recovery, inbox placement, hosted approval isolation and security gates. No public launch.

## C21 safe pause after 6357e5d

GitHub application revision 6357e5d passed isolated Larastan level 5, PostgreSQL (133 tests), SQLite (130 passed, 3 skipped), Pint, Vite and Playwright with axe. The production Docker image from that commit passed local checks for health (200), restricted root (401), gated login (200) and noindex. Render last confirmed 5c7dc09. No rollout of 6357e5d yet. Catalog digests unchanged across 127 published, 27 draft and 2 archived records.

Resume with the restricted rollout in Cris’s workspace and recheck the live hash, gate and digests. Sequential staging samples were 578 ms for health, 4.84 s for login and 3.98 s for Explore. Investigate latency. Scheduling inspection only. Four daily tasks and one weekly collection still require an isolated rehearsal, durable duplicate protection and an authenticated trigger. One active source requires eligibility review. Do not run maintenance on live data as a test.

See the reviewer checkpoint below for synthetic accounts and remaining release gates. Keep MFA enabled. Approval must use isolated data. Gmail Spam, reviewer recovery, security, operational recovery and physical Android acceptance remain open. Preserve unrelated local edits and ignored credentials. No public launch.


## C21 reviewer acceptance and analysis

Resume after 5c7dc09 on Render. Do not repeat enrollment. Use the ignored QA file for the synthetic owner and staging reviewer. Reviewer TOTP is Windows DPAPI protected in the ignored MFA file. Recovery codes were not captured. Preserve MFA. Requests 1 and 2 ended in changes requested and rejected. Do not approve synthetic data into the real catalog. Use an isolated copy for approval tests. Next check deployment, performance, scheduling, backup, security and sender authentication. No launch.

## C21 MFA recovery correction

Two stale account snapshots reproduced recovery code reuse. The controller now checks the stored hash under a row lock and commits consumption and audit before granting the session. The regression failed before correction. Afterward 9 tests and 76 assertions passed on each of SQLite and PostgreSQL 18. This exercises stale reads, not simultaneous HTTP traffic. Confirm restricted rollout and hosted admin acceptance before closing the finding.


## C21 hosted account acceptance

Start with admin recovery concurrency and remaining diagnostics. Render runs 5581915. The verified synthetic C21 Staging QA owner uses the NEXT_PASSWORD entry in the ignored QA file. Do not repeat registration. Continue isolated hosted business review and storage tests without changing legitimate listings. Retain security, scheduling, deliverability and Android gates.

## C21 restricted staging rollout

Render confirmed 9b0dea2 live on the existing free staging service, including 25adb02. Corrected MAIL_FROM_NAMEe and confirmed five saved mail keys. Hosted delivery remains unverified. Initial pre-deploy requests returned 502 before recovery. Post-deploy HTTPS health returned 200, anonymous root 401 with Basic challenge and authenticated Explore 200. Neon verified TLS and unchanged destination digests before and after rollout (127 published, 27 draft, 2 archived).

Next verify hosted registration and password recovery with the approved inbox. Local Mailjet samples previously reached Spam. Retain all release gates including sender authentication, 57 analysis findings, scheduling, hosted security and physical Android checks. No public launch.


## C21 pause after 25adb02

Last confirmed live Render commit 7f43675. No save or deployment confirmed this session. Inspect the existing staging Environment draft first. Two MAIL_MAILER rows were visible before the interrupted removal attempt. Keep the imported mailjet row and all staging protections. Check for duplicates before saving. Deploy 25adb02 manually, verify Events, HTTPS, health, restricted access and database-backed Explore, then test hosted verification and recovery. No catalog writes. All security gates remain open. No public launch.


## C21 staging follow-up after 49f398b

Resume in the existing Render service. Keep the new Mailjet driver and remove the duplicate array driver in the unsaved draft. Verify the gate before and after rollout. The sender is active under LakbayLink staging. Avoid resending the three business samples. Test verification and recovery next.

### Earlier status

The C21 recovery commit is 043a0f6. Later authentication corrections require users to sign in after registration. Treat the [security checklist](SECURITY_AUDIT.md) as open. Confirm the sender under LakbayLink staging, not the primary account. No need to recreate secrets or infrastructure.

## C21 safe pause

Read the C21 checkpoint first. Restricted staging exists. Do not recreate services, reimport the catalog or touch My Workspace. The initial live deployment is 7f43675. Later PHP corrections and decision notifications need a reviewed manual rollout. Confirm secondary Mailjet sender status via the dedicated API credentials before enabling real email. Use [deployment instructions](DEPLOYMENT_GUIDE.md). No public launch.

## C20 final acceptance

Scope is frozen. The owner authorized restricted, isolated, no-billing Render Free staging. My Workspace shares capacity with IskoLink and does not qualify. No public launch. See the [deployment gate](DEPLOYMENT_GUIDE.md) and [Android checklist](FINAL_ACCEPTANCE_REPORT.md). Resume with device testing or a separately authorized isolated workspace. Set LAKBAY_AXE_PATH to a trusted local axe.min.js before running the browser script to include automated WCAG checks. Without that variable the script runs its built-in checks only.

## Business management checkpoint C18

Implementation 4d89d6d adds business management to the core scope. Read [business access](administration.md), [database changes](DATABASE_ERD.md) and [verification](FINAL_ACCEPTANCE_REPORT.md). Migration 2026_12_26_043540 is already applied to lakbaylink_dev. Preserve its 156 real listings and the original eight category milestones. Never reimport the master to initialize business assignments. Use synthetic data for ownership testing.

See the [architecture audit](ARCHITECTURE_AUDIT.md) for current findings. After building assets, run `node tests/playwright/verify-map.mjs` with configuration uncached and port 8797 free. It uses temporary SQLite data, blocks external browser requests and checks explicit guest import consent.

Resume from [the latest checkpoint](../PROGRESS_CHECKPOINT.md). Reviewed subsets 01–09, the museum photo correction and the [Pearl Farm dispute](REAL_DESTINATION_CATALOG_REPORT.md) are already in local PostgreSQL. Keep the master and verified import evidence separate. Follow [the production gates](finalization/04_ACCEPTANCE.md) for Batches 8 and 9.

The [production review](PRODUCTION_READINESS.md) records the isolated restore rehearsal and current blockers. Keep the [deployment guide](DEPLOYMENT_GUIDE.md) separate from authorization to act.

Research imports require independent source review. Follow [the schema rules](../research/schema/README.md) before using the master file. Its publication recommendations include unresolved operating status.

Codex resumed local finalization. Start with [the checkpoint](../PROGRESS_CHECKPOINT.md) and the owner’s local finalization instructions. The earlier pause still applies to external accounts, email services and deployment. Historical resume notes follow.

**Owner pause. Do not resume FreeDNS automatically, contact support, create accounts or deploy.** Obtain explicit owner authorization before contacting FreeDNS support or opening any additional external account. Do not purchase services or reset shared credentials.

## Resume sequence

1. Read [AGENTS.md](../AGENTS.md), [PROGRESS_CHECKPOINT.md](../PROGRESS_CHECKPOINT.md) and this handoff.
2. Inspect `git status -sb`, `git log -5 --oneline`, staged and unstaged diffs. Identify unfinished work before editing. At checkpoint creation, local Boost setup affected AGENTS.md, CLAUDE.md, composer.json and composer.lock. Untracked tooling included .agents/, .claude/, .mcp.json, .serena/ and boost.json. Only the reading instruction in AGENTS.md belongs to this documentation commit. Preserve local changes. Local mail settings remain in log mode with SMTP prepared. Never print or commit secrets.
3. Review commit `1d467b0a09b101d54d1e38757d38ab142588de45`, especially `app/Mail/MailjetTransport.php`, `app/Providers/AppServiceProvider.php`, `app/Domains/TripPlanning/AuthController.php`, `config/mail.php`, `render.yaml` and `tests/Feature/MailjetTest.php`. Continue from the verified baseline. Preserve architecture, authentication, recommendation engine, UI, database records and owner-approved requirements. Do not reinitialize Neon, publish drafts or repeat completed work and full suites without cause.
4. When the owner resumes work, present a recommended email approach before modifying external services. Update the shared checkpoint after every significant implementation batch.

## Approved Brand Identity & UI Refinement State

- **Approved Visual Direction:** **Immersive Cartographic Editorial Design** (Concept D brand identity selected by owner).
- **Approved Palette:** Deep evergreen `#17372C`, Forest green `#234E3E` (primary interactive), Terracotta `#B97550` (sparingly for decorative pathways, cartographic accents, gallery indicators), Muted sage `#A8B8A5`, Warm ivory `#F7F5EF`.
- **Owner Logo Status:** Extracted Concept D logo & compact mark from owner-approved board into `public/brand-assets/` (`lakbaylink-logo.png`, `lakbaylink-logo-white.png`, `lakbaylink-mark.png`, `lakbaylink-mark.svg`, `icon-192.png`, `icon-512.png`), `public/favicon.png`, `public/favicon.ico`, and `public/manifest.webmanifest`. Integrated across public header/footer, auth pages, and admin sidebar via `<x-brand-logo />`.
- **Completed Cross-Agent Recovery & Batches A–H:**
  - Resolved all 5 Codex findings: fixed guest merge test fixture (`pearl-farm-cove-demo`), aligned My Trips assertions with the approved redesign, prevented unrecognized search queries from silently returning unrelated curated destinations (`DestinationDiscoveryService`), fixed `/admin/queue` route (`admin.destinations.publication`) and evidence display (`verification_records.evidence_notes` + `source_observations.source_url`), and implemented selective `merged_indexes` removal in `localStorage` so skipped/invalid drafts are preserved (`TripController::mergeGuest`, `resources/views/trips/index.blade.php`).
  - Redesigned `/my-trips` (`resources/views/trips/guest.blade.php`) with the Concept D Immersive Cartographic Editorial layout, local draft planning (`lakbay_guest_trips_v1`), `en`/`fil`/`ceb` translations, and merge outcome notice.
  - Distinguished empty published catalog (`"We're preparing more places for you to explore."` without `"Show all places"`) from genuine filter mismatch (`"No places match your current preferences..."` with `"Show all places"`) in `DiscoveryController` and `resources/views/partials/explore-results.blade.php`.
  - **Real Destination Catalog Completion (`VerifiedRealCatalogSeeder`):** Under explicit owner directive (`VERIFIED DESTINATION PUBLICATION AUTHORIZATION`, 2026-12-25), enriched, verified, and published **32** real Davao City & Samal Island destinations across all 8 categories (`23` with confirmed prices, `21` with confirmed operating hours, `20` with verified coordinates, `8` with `16` CC0/CC BY-SA 4.0 Wikimedia Commons photos in `public/images/destinations/`), archived **2** confirmed closed properties (`Marco Polo Davao`, `Bluejaz Beach Resort & Waterpark`), and retained **33** unverified candidates as `draft`. Sample records remain isolated (`0` in normal Explore).
  - **External Research Batch 01 Integration (`app/Console/Commands/ImportResearchBatchCommand.php`):** Reusable idempotent importer `php artisan lakbay:import-research {file}` processed `research/lakbaylink_research_batch01.json` (`8` matched existing records, `0` inserted, `8` updated, `5` newly published under owner directive — *Chema's by the Sea*, *Club Samal Resorts*, *Acacia Hotel Davao*, *Microtel by Wyndham Davao*, *The Apo View Hotel* — `3` withheld in `draft` due to `operating_status: unconfirmed` — *Cavanico Il Mare Resort*, *Gap Farming Resort*, *Japanese Tunnel Davao* — `12` source observations added, `1` price range upserted, `7` operating hour rows upserted, `9` amenity mappings upserted). Re-run verified `0` duplicates. Total `lakbaylink_dev`: **`37` published real**, **`2` archived closed**, **`28` draft**.
  - **External Research Batch 02 Integration:** Processed `research/lakbaylink_research_batch02.json` via `php artisan lakbay:import-research` (`11` processed: `7` existing updated, `4` new Paramount Coffee branches inserted, `5` newly published under owner directive — *Paramount Coffee (Mabini)*, *Twin Palms*, *Lanang*, *SM Ecoland*, *Riverfront* — `6` withheld in `draft`: relocated *FROG Kaffee & Roastery* pending walk-in/category review + secondary/mirror/directory records *Yellow Fin Seafood Restaurant (Ecoland)*, *Dencia's Restaurant*, *Grand Regal Hotel Davao*, *New Davao Famous Restaurant*, *Dolores Seaside Samal*). Re-run verified `0` duplicates. Total `lakbaylink_dev`: **`71` real candidates** (**`42` published**, **`2` archived closed**, **`27` draft**).
  - **External Research Batch 03 Integration:** Processed `research/lakbaylink_research_batch03.json` via `php artisan lakbay:import-research` (`6` processed: `5` existing updated, `1` new inserted — *Giant Clam Sanctuary* with `Taklobo Tours` alias matching — `3` newly published under owner directive with access caveats — *Mount Puting Bato*, *Sanipaan Shoal (Vanishing Island)*, *Giant Clam Sanctuary* — `1` published existing enriched — *National Museum of the Philippines – Davao & Museo Dabawenyo* with `+639985579370`, `davao@nationalmuseum.gov.ph`, and NMP/Museo Dabawenyo floor-distinction evidence notes — `2` withheld in `draft`: *Maxima Aqua Fun* due to conflicting closure vs. tourism listing [not archived], and *Davao Museum of History and Ethnography* relocated to AdDU Jacinto campus pending public reopening confirmation). Re-run verified `0` duplicates. Total `lakbaylink_dev`: **`72` real candidates** (**`45` published**, **`2` archived closed**, **`25` draft**).
  - **External Research Batch 04 Integration:** Processed `research/lakbaylink_research_batch04.json` via `php artisan lakbay:import-research` (`7` processed: `4` existing updated — *The Fat Cow* operator address & hours, *Kapeweñoz* reconciled to *Kapeweñoz V. Mapa*, *Barrio Bistro (Obrero)* street-only address without disputed #45, *Ahfat Seafood Plaza (DGT)* kept separate from old Victoria Plaza — `3` new inserted — *Asian Cow*, *Ta-Cow* with split breakfast/lunch-dinner schedule note, *Kapeweñoz Dacudao* — `7` published under owner directive, `0` withheld). Re-run verified `0` duplicates. Total `lakbaylink_dev`: **`75` real candidates** (**`52` published**, **`2` archived closed**, **`21` draft**).
  - **External Research Batches 05–10 & Master Research (`R-initial`) + Standardized Schema v2.0 + Backlog Exports:**
    - Upgraded `app/Console/Commands/ImportResearchBatchCommand.php` with `--dry-run`, `--report=<path>`, `--include-legacy`, `media_manifest` separation (Batch 09 never creates destination rows), unsourced discovery-lead skipping (no fabricated verification records), `enrich_only` protection (`People's Park Davao` free `0.00` admission added without overwriting hours/status), `pricing_observations` preserved in notes without creating fake `per_person` budgets, `opening_hours` object handling, lookalike-domain hold protection (*Pearl Farm Beach Resort* kept `published`, `disputed` verification flagged, lookalike domains never written to `official_website_url`), `air conditioning` -> `aircon` and `admission` -> `entrance_fee` mappings, and expanded alias/ID/slug matching.
    - Created standardized schema deliverables: `research/schema/lakbaylink-research.schema.json`, `research/schema/lakbaylink-research.example.json`, `research/schema/README.md`.
    - Created `app/Console/Commands/ExportResearchBacklogCommand.php` (`php artisan lakbay:export-research-backlog`) generating `research/exports/catalog_snapshot.json` (**92** real destinations, excludes sample & user PII), `research/exports/research_backlog.json` (**90** active items), and `research/exports/coverage_gaps.json` (**62/125** published vs planning target).
    - Integrated `lakbaylink_research_batch05.json`–`batch10.json` and `lakbaylink_master_research.json` (`new_research` campaign `R-initial`). Verified idempotency (`inserted: 0`, `published: 0`, `observations_added: 0` on re-run). Total `lakbaylink_dev`: **`92` real candidates** (**`62` published**, **`28` draft**, **`2` archived closed**).
    - Verified targeted `ResearchImportAndExportTest` + `AdminVerificationTest` on SQLite (**14/14 · 147 assertions · 1.40s**) and PostgreSQL 18 (**14/14 · 147 assertions · 5.18s**); Pint clean.
  - **Admin Research Dashboard, Batch 09 Media Processing & API-Independence Verification (post-`f9f32c8`):**
    - Verified all 4 Batch 09 Wikimedia Commons files via official API (all CC BY-SA 4.0): attached `images/destinations/pearl-farm-beach-resort-1.jpg` (`1086×724`, `249 KB`, Wikityrey) to real `Pearl Farm Beach Resort` (**9** published real destinations with authorized photos); stored 3 regional collection photos separately in `public/images/collections/` (`davao-city-skyline.jpg`, `downtown-davao-city.jpg`, `samal-island-coast.jpg`) with `CREDITS.json` attribution/modification notices.
    - Added `/admin/research` (`app/Domains/Administration/ResearchCompletenessService.php`, `AdminController::research`, `POST /admin/research/export` with audit logging, `resources/views/admin/research.blade.php`, sidebar link in `resources/views/layouts/admin.blade.php`).
    - Fixed Carbon 3 signed `diffInDays()` bug in stale-evidence detection (`ResearchCompletenessService` and `ExportResearchBacklogCommand` now use `Carbon::parse()->lt(now()->subDays($staleDays))`).
    - Refreshed `research/exports/*.json` and verified `ResearchDashboardAndApiIndependenceTest` (`Http::preventStrayRequests()` on public workflows + RBAC + stale detection), `ResearchImportAndExportTest`, and `AdminVerificationTest`: SQLite **16/16 · 169 assertions · 4.57s** · PostgreSQL 18 **16/16 · 169 assertions · 6.21s**. Pint clean.
  - **Local Admin Access (`lakbaylink_dev`):** `0` provisioned admins. Provision locally with `php artisan lakbay:create-admin <email>`, sign in at `/login`, enroll MFA at `/admin/security`, and review remaining `28` `draft` candidates at `/admin/queue`.

## Email decision and evidence

IskoLink’s Mailjet and DNS configuration remains untouched. ClouDNS rejected `lakbaylink.abrdns.com` because IskoLink occupies its only free zone. FreeDNS rejected SPF for `lakbaylink.8bit.ca` because the shared parent restricts SPF to its owner. Neither is a verified LakbayLink sender domain. The owner suspended FreeDNS pending alternatives.

Evaluate an individually verified Mailjet address first, checking whether sender authentication and alignment can be demonstrated. Compare free DNS providers allowing ownership TXT, SPF, nested DKIM and DMARC records, independent ClouDNS only if account policies permit it, and other reliable free transactional services supporting Render over HTTPS. Prioritize simplicity, authenticated delivery and zero mandatory recurring cost.

Render Free blocks SMTP port 587. Keep the implemented Mailjet HTTPS mailer unless a different approach is approved. Reported Mailjet Free caps are 6,000 emails monthly and 200 daily across the account, including IskoLink if shared. LakbayLink records accepted notification submissions and failures. Utilization estimates exclude other apps. Account totals, remaining quota and delivery are unavailable locally.

## Render and verification gates

- Owner entered `APP_KEY`, `APP_URL` and `DB_URL`. Preserve the draft. Pending fields are `MAIL_USERNAME`, `MAIL_PASSWORD` and `MAIL_FROM_ADDRESS`. Transfer credentials securely only after selecting the provider and verifying the sender. Never put actual values in shared documentation.
- Before submission, verify the draft reflects the current Blueprint (`MAIL_MAILER=mailjet`, display name LakbayLink), resolve credentials and sender verification, and test live delivery to an authorized isolated inbox. SPF, DKIM, DMARC alignment, SMTP authentication, live API acceptance and inbox placement are unverified. The successful STARTTLS handshake established transport encryption only.
- **Leave the Blueprint unsubmitted until readiness requirements are met and the owner explicitly authorizes deployment.** After authorized deployment, check registration, resend, recovery, sender headers, HTTPS link host, invalid and expired links, and hosted smoke checks before public activation.
