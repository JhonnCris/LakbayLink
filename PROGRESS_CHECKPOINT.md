# LakbayLink — Progress Checkpoint

## Travel Circles v1.1 · 27 December 2026

Feature branch only. The local database has 19 migrations. SQLite regression testing passed 164 tests with four skips. All nine targeted PostgreSQL tests passed, including concurrent updates and migration rollback. Three-user Chromium verification passed. See [acceptance and remaining release gates](docs/TRAVEL_CIRCLES_ACCEPTANCE.md). Keep production disabled pending cleanup scheduling, backup retention review, CI and separate production authorization. Physical Android is unavailable.

## Firebase background delivery · 27 December 2026

Render Free is live on 109a848 with Firebase Spark, FCM HTTP v1 and 18 migrations. This supersedes the foreground-only limitation below. A real trip update from another session reached the installed Android app both in the background and when fully closed. Tapping the alert opened the matching inbox entry. Opt-out and cleanup passed. See [acceptance evidence](docs/FINAL_ACCEPTANCE_REPORT.md).

## Android alerts resolved · 27 December 2026

Public release e8368ee supersedes the earlier blocked native display result. Android blocked Chrome notifications and the site permission remained denied until allowed separately. The owner saw a real notification from the installed app with a simulated unread response. Fixed stale preferences after returning from settings. Focused browser regression, build and CI passed. The phone loaded the new production bundle and the worker reported one new alert on retest. No fresh permission prompt was observed because permission was granted in settings. Alerts require the app open and visible. QA traveler created and removed 1, retained 0. No remaining QA session, role or reset token. Three existing accounts and 156 destinations preserved.

## Public accounts live · 27 December 2026

Live recovery passed and public access is active on 97849e5. QA cleanup verified. See [release closure](docs/FINAL_ACCEPTANCE_REPORT.md) for Android limitations and the Sunday observation condition. Earlier browse-only and restricted checkpoints below are historical.

## 27 December 2026 · Browse mode restored

Application release 97849e5 is live. This entry supersedes earlier readiness and cleanup counts. Public home, health, Explore and notification worker returned 200, admin redirected (302), registration stayed gated (503) and the deleted QA destination returned 404. Keep registration gated until a controlled QA mailbox reset link is redeemed and login with the new password succeeds. Never use the owner's account for this check.

Production QA accounts created 3, deleted 3, retained 0. Removed three applications, proofs, one destination, trip, bookmark and associated QA access. No remaining operational QA records identified. Required audit and aggregate activity history preserved. Baseline 3 users, 156 destinations and 2 existing applications preserved.

See [acceptance evidence](docs/FINAL_ACCEPTANCE_REPORT.md) for release checks, device coverage and open items.

## Account notices and alerts · 27 December 2026 Manila

Local release candidate tested with isolated databases. See [acceptance report](docs/FINAL_ACCEPTANCE_REPORT.md). All eight QA messages have Mailjet sent status. Registration confirmed in Gmail Spam. Prior 550 failures remain separate. Do not resend. Keep browsing restrictions until actual verification and recovery links work in the intended environment. Apply the new read timestamp migration through the normal release process before enabling the inbox. No production changes.

## Independent acceptance · 27 December 2026 Manila

See [acceptance evidence](docs/FINAL_ACCEPTANCE_REPORT.md). Keep browsing access unchanged. Live 156 reconciled, 98 pins matched, 29 searches, 27 drafts, two archived. Isolated account, MFA, vendor and publication checks passed. Gmail delivery remains blocked. Check Sunday collection after 09:57 UTC and confirm the Render revision before sign-off. No deployment or production writes by QA operators.

## On-device route guidance · 27 December 2026

**Live revision [4199902](https://github.com/JhonnCris/LakbayLink/commit/4199902)** passed [CI](https://github.com/JhonnCris/LakbayLink/actions/runs/52015878823). Render Events confirmed deployment to https://lakbaylink.ddnsfree.com. On both screen sizes the National Museum route kept just the selected pin visible, switched to walking and restored nearby pins on close. The origin cleared from the navigation link. Health returned 200 and guest access to admin redirected. The final read-only comparison matched all 156 records. No further deployment is needed for this documentation checkpoint.

Render confirmed `4d3d58a` after [CI 52015176608](https://github.com/JhonnCris/LakbayLink/actions/runs/52015176608). Production matched all 98 pins and all 156 database IDs, slugs and statuses (127 published, 27 draft, 2 archived). Chrome at 390 and 1366 px verified road and walking guidance from a simulated origin, gallery position, Back, search, pagination and guest trips. A follow-up hides nearby clusters during guidance because they covered the starting point on mobile. Closing directions restores markers and clears the origin.

The route preview uses a local road graph and an on-demand browser worker. Driving and walking follow mapped roads between nearby access points. Travel times exclude live traffic, stops and ferries. Manual pins work without location permission. Google navigation, area exploration and photo or review searches open separately. No account, database or paid service changes.

The 127 published places include 9 mapped entrances, 29 point features, 45 approximate areas, 15 surrounding venues and 29 without reliable pins. Map evidence comes from OpenStreetMap, not on-site inspection. The previous external-only route guidance is superseded.

Local checks passed on PostgreSQL (152), SQLite (149 with 3 skips), Node routing (2), PHPStan, Pint, Vite, Playwright and axe. Browser checks used simulated origins at desktop and mobile widths, including denied or unavailable GPS, coarse readings, a failed download, slow retry, approximate pins and address-only fallback.

## Interactive map live · 27 December 2026

Render Events confirmed [`2429ab8`](https://github.com/JhonnCris/LakbayLink/commit/2429ab8) after [CI 52011529139](https://github.com/JhonnCris/LakbayLink/actions/runs/52011529139). Guest access at https://lakbaylink.ddnsfree.com and `/_health` returned 200. The hosted database matched all 156 local IDs, slugs and statuses. All 93 public pins matched their reviewed coordinates.

Continues `2a46b4a`. Home, Explore, details, comparisons, saved places and guest stops share a single on-demand map. Explore sends the whole filtered marker set. Browser Back restores the list, gallery and scroll state. Routing stays in Google Maps. No database writes, migrations, credentials or paid resources were needed for the map.

Checked all 127 published records. 29 matched a named point, 51 matched a mapped area and 13 matched the surrounding venue. The remaining 34 use address lookup, including one disputed location with its address withheld. The [location dataset](resources/map-locations.json) uses OpenStreetMap data under ODbL. Local API checks matched all 93 selected features.

PostgreSQL passed 152 tests with 1,390 assertions. SQLite passed 149 with 3 skipped. The isolated Playwright suite passed, including map failure and accessibility. Desktop and mobile Chromium loaded live tiles, tested return navigation and saved a stop. A simulated geolocation check verified opt-in only. Pint, Vite and Larastan level 5 passed. Physical Android and in-person entrance accuracy remain unverified.

## C21 discovery checkpoint · paused before map preview

Based on `55e6eff`. Render Events still showed `f5c9a58` live. No deploy or catalog changes in this checkpoint.

- Centered pagination and fixed raw JSON navigation from live results and suggested filters. The old café page 2 URL now opens HTML. Added keyboard previews on Home and Explore, branch-specific Google Maps review searches, and directions on photos and missing-photo pins.
- Directions currently open Google Maps separately. Reviews stay on Maps. No Google data was imported. “Unli wings” offers a Maps search when the catalog has no match.
- Passed 35 focused tests with 248 assertions on each of SQLite and isolated PostgreSQL, Pint, Larastan level 5, Vite, and the isolated Playwright suite. Desktop and mobile checks covered the old link, refresh, Back, branch previews and link targets. One earlier registration navigation timed out and passed on rerun. External route guidance and physical Android remain unverified.
- Next work is the in-page map preview and return flow in the handoff. Resume from this checkpoint before deployment.

## C21 guest release on the LakbayLink domain · 27 December 2026

Render confirmed `f5c9a58` live at https://lakbaylink.ddnsfree.com after [CI 51966347201](https://github.com/JhonnCris/LakbayLink/actions/runs/51966347201). This is a guest release with staff MFA. The former homepage redirects here. Keep other old paths reachable for trips stored on the original browser origin.

Neon retained all 156 IDs, slugs and statuses (127 published, 27 draft, 2 archived). Reviewed photography now covers 21 places with 33 credited photos. The remaining 106 have review notes. The guest landing page uses published records even when there are no curated collections. See the acceptance report for actual tests. [The scheduled run](https://github.com/JhonnCris/LakbayLink/actions/runs/51972189830) succeeded after the daily tasks had already finished. Verify the next fresh UTC day and Sunday source work against Operations. Account delivery and device testing remain open. Backup and recovery remain deferred.

## C21 public browsing release 180fea7

The owner authorized a public launch with browsing only while email is unreliable. The existing Render service at https://lakbaylink-staging-c21.onrender.com serves guests without Basic authentication. The service name is historical. Render activated `LAKBAY_ACCESS=browse` on 8986545. Render then deployed 180fea7 after CI 51951494457 passed. Touch and desktop pagination and filter checks passed on the live site. A clean browser verified anonymous access, private route restrictions and sitemap coverage. Preserve the 127 published, 27 draft and 2 archived destinations. The status group checksums matched. This entry supersedes prior instructions to wait for launch approval.

Keep tourist and business accounts paused. Verify a real GitHub schedule event against Operations, including the Sunday source job. Backup and recovery remain owner-deferred.

## C21 operator monitoring and email acceptance 8f3b312

Restricted staging 8f3b312. CI 51946496158 passed. Discovery Samal operator monitoring queued one observation and three pending proposals, with no extra job on replay. All 156 destination digests matched by status. GitHub manual dispatch 51946574354 skipped four completed tasks. Automatic schedule and Sunday execution remain unverified. No public activation or new paid resources. Health 200, anonymous root 401, authenticated Explore 200 and noindex.

## C21 research retry checkpoint 24a39ba

Render deployed 24a39ba to restricted staging. CI 51939381240 passed. Health 200, anonymous root 401, gated Explore 200 noindex. All three Neon destination digests unchanged (127 published, 27 draft, 2 archived). Four maintenance completions. Public launch blocked. No paid resources or IskoLink changes.

## C21 Explore release e22921c

Restricted Render revision e22921c is live. GitHub CI 51937984765 passed. Anonymous root 401, health and gated Explore 200 with noindex. Neon digests matched all 127 published, 27 draft and 2 archived destinations. No public launch or changes to DNS, billing or IskoLink.

## C21 restricted runtime 24c3aba

Render reports 24c3aba live on restricted Free staging. CI 51936142253 passed. The Apache worker home correction restored PostgreSQL TLS access after 27f4158 returned 500. No rollback. All three Neon row digests matched the baseline (127 published, 27 draft, 2 archived). Public activation remains blocked. Earlier entries are historical.

## C21 restricted release 6399074

Render confirmed 6399074 live on restricted Free staging after CI 51931747812 passed. HTTPS health 200, anonymous root 401, gated Explore 200. Neon status-group digests unchanged for 127 published, 27 draft and 2 archived. Admin MFA, four maintenance completions and logout verified. The daily timer was enabled, but no schedule event appeared by 10:07 UTC for the 09:57 slot. Hosted dispatch 51930820424 passed.

## C21 maintenance and release evidence

CI passed for 1ebed0b. Four daily maintenance tasks ran against Neon with a separate limited role. GitHub dispatch 51930820424 confirmed all four replay skips. The daily 09:57 UTC timer still needs independent event evidence. All catalog digests still match. Render last confirmed 18b2794. No public launch.

## C21 restricted admin rollout

GitHub CI passed for 18b2794. Applied only the nullable users.suspended_at migration to isolated Neon and verified its registration. Render confirmed 18b2794 live on the existing Free staging service. HTTPS health 200, anonymous root 401 and gated Explore 200. All 156 catalog row fingerprints matched by status before and after rollout.

## C21 admin and public access candidate

Local candidate adds account controls, dashboard counts, operations history and explicit public access configuration. PostgreSQL passed 138 tests (1,230 assertions) and isolated suspension migration rollback and reapply. SQLite passed 135 with three skips (1,204 assertions). Pint and isolated level 5 static analysis passed. Last confirmed restricted Render revision remains ae54bbc. See deployment guide before updating staging.

## C21 restricted rollout and maintenance rehearsal

Render confirmed ae54bbc live in restricted staging. Application code matches 6357e5d. Before and after deployment HTTPS health returned 200, anonymous root 401 and gated Explore 200. All three Neon digests matched (127 published, 27 draft, 2 archived). The maintenance CLI passed isolated checks. Hosted scheduling remains disabled.

## C21 safe pause after 6357e5d

GitHub application revision 6357e5d passed isolated Larastan level 5, PostgreSQL (133 tests), SQLite (130 passed, 3 skipped), Pint, Vite and Playwright with axe. The production Docker image from that commit passed local checks for health (200), restricted root (401), gated login (200) and noindex. Render last confirmed 5c7dc09. No rollout of 6357e5d yet. Catalog digests unchanged across 127 published, 27 draft and 2 archived records.

Resume with the restricted rollout in Cris’s workspace and recheck the live hash, gate and digests. Sequential staging samples were 578 ms for health, 4.84 s for login and 3.98 s for Explore. Investigate latency. Scheduling inspection only. Four daily tasks and one weekly collection still require an isolated rehearsal, durable duplicate protection and an authenticated trigger. One active source requires eligibility review. Do not run maintenance on live data as a test.

See the reviewer checkpoint below for synthetic accounts and remaining release gates. Keep MFA enabled. Approval must use isolated data. Gmail Spam, reviewer recovery, security, operational recovery and physical Android acceptance remain open. Preserve unrelated local edits and ignored credentials. No public launch.


## C21 reviewer acceptance and analysis

Render confirmed 5c7dc09 live. Health 200, anonymous 401, gated Explore 200 and unchanged digests for 156 records. Hosted owner and reviewer tests are in the acceptance report. Subsequent static analysis fixes passed locally and require rollout.

## C21 MFA recovery correction

Two stale account snapshots reproduced recovery code reuse. The controller now checks the stored hash under a row lock and commits consumption and audit before granting the session. The regression failed before correction. Afterward 9 tests and 76 assertions passed on each of SQLite and PostgreSQL 18. This exercises stale reads, not simultaneous HTTP traffic. Confirm restricted rollout and hosted admin acceptance before closing the finding.


## C21 hosted account acceptance

Render confirmed 5581915 live. The missing Account resend control was restored in three languages. Hosted registration, sign-in, resend, verification, recovery and sign-in after reset passed. All three messages landed in Spam. See the acceptance report. Static analysis decreased to 42 diagnostics locally.

## C21 restricted staging rollout

Render confirmed 9b0dea2 live on the existing free staging service, including 25adb02. Corrected MAIL_FROM_NAMEe and confirmed five saved mail keys. Hosted delivery remains unverified. Initial pre-deploy requests returned 502 before recovery. Post-deploy HTTPS health returned 200, anonymous root 401 with Basic challenge and authenticated Explore 200. Neon verified TLS and unchanged destination digests before and after rollout (127 published, 27 draft, 2 archived).

Next verify hosted registration and password recovery with the approved inbox. Local Mailjet samples previously reached Spam. Retain all release gates including sender authentication, 57 analysis findings, scheduling, hosted security and physical Android checks. No public launch.


## C21 pause after 25adb02

Last confirmed live Render commit 7f43675. No save or deployment confirmed this session. Inspect the existing staging Environment draft first. Two MAIL_MAILER rows were visible before the interrupted removal attempt. Keep the imported mailjet row and all staging protections. Check for duplicates before saving. Deploy 25adb02 manually, verify Events, HTTPS, health, restricted access and database-backed Explore, then test hosted verification and recovery. No catalog writes. All security gates remain open. No public launch.


## C21 staging follow-up after 49f398b

Mailjet confirms the staging sender is active. Three business decision emails reached Gmail Spam. Render still needs the draft mail settings saved and the security release deployed. Last confirmed live build 7f43675. Local level 5 analysis fell from 137 findings to 57. Scheduling and hosted acceptance remain open.

### Earlier status

## C21 security follow-up

Recovery checkpoint 043a0f6 is pushed. Registration now requires sign-in, intended redirects require a local path, and recovery errors are uniform. See [security review](docs/SECURITY_AUDIT.md) and [test results](docs/FINAL_ACCEPTANCE_REPORT.md). These changes are local to the repository until manual rollout. The last confirmed Render build was 7f43675. Health recovered to 200 and Explore returned 200 behind the gate. Dedicated sender remains inactive. Continue with secondary sender validation, security gates, scheduling and hosted verification. No public launch.

## C21 recovery | Restricted staging

Recovered the interrupted checkpoint. Remote main was 7f43675, the initial gated deployment. Local decision notices, type corrections and tests were not in that release. PostgreSQL passed 133 tests with 1,127 assertions. SQLite passed 130 with 1,103 assertions and three skips. Chromium with axe, Pint and Vite passed. The initial level 5 Larastan run reported 137 diagnostics. Review and rerun before release.

Neon status digests matched C19 on recovery. Do not reimport. The dedicated Mailjet sender still returned Inactive despite primary account verification. No external delivery verified. Continue the security review, scheduler, hosted acceptance and controlled rollout. See [handoff](docs/AGENT_HANDOFF.md). No public launch.

## C20 | Local acceptance after 1305acf

Fixed four accessibility issues across five templates. Extended browser coverage through public discovery and revision approval. PostgreSQL passed 133 tests. SQLite passed 130 with three PostgreSQL skips. Chromium with axe, production build, Docker smoke and isolated restore passed. All 156 catalog records matched C19 by status digest. No schema or dependency changes.

Restricted staging was authorized conditionally. The only available Render workspace shares quota with IskoLink. No hosted changes. Public launch remains unauthorized. Resume with the [Android checks](docs/FINAL_ACCEPTANCE_REPORT.md) and [isolated staging requirements](docs/DEPLOYMENT_GUIDE.md).

## C19 | Business upload recovery

Fixed optional photo validation after a failed conversion. The isolated [Chromium regression](docs/FINAL_ACCEPTANCE_REPORT.md) reproduced the failure and passed after the fix. All three development catalog digests still match C18. Physical camera and assistive technology checks remain open. Hosted deployment stays paused.

## C18 | Business owner and establishment management | 2026-12-26

Preserved c549c3f. Implementation 4d89d6d adds free business enrollment, protected evidence, claims and disputes, managed listing revisions, staff controls, engagement and importer safeguards. PostgreSQL migration 2026_12_26_043540 is applied locally. All three [catalog digests](docs/FINAL_ACCEPTANCE_REPORT.md) matched. No pending migrations. No research imports into development.

PostgreSQL passed 133 tests (1,124 assertions). SQLite passed 130 (1,100 assertions), skipping three PostgreSQL cases. Separate PHP workers, isolated restore, Vite, Pint, scoped static checks, Playwright and production image smoke passed. See [handoff](docs/AGENT_HANDOFF.md) and [remaining operational gates](docs/PRODUCTION_READINESS.md). No hosted changes. Do not activate Batch 8 or 9 without owner authorization.

## Finalization C17 | Batch 8 local preparation | 2026-12-26

[Local acceptance](docs/FINAL_ACCEPTANCE_REPORT.md) recorded. Atomic source staging now rolls back on failure, limits error disclosure and signals scheduler failure. PostgreSQL passed 121 tests (917 assertions). SQLite passed 119 (902 assertions), skipping two PostgreSQL cases. After the audit role change, nine focused tests passed on each engine. Pint, Vite and Blueprint YAML syntax passed.

The Apache image built with committed dependency locks and passed the internal Docker smoke test with PostgreSQL 18. Synthetic dump and restore matched. See [readiness](docs/PRODUCTION_READINESS.md) and [runbook](docs/DEPLOYMENT_GUIDE.md). Docker Desktop was started locally. Temporary services were stopped. No live activation, mail, hosted database writes or DNS changes. No catalog imports. Owner work remains separate.

Next resolve a sustainable ₱0 host, scheduling and backup location. Render Free is a staging candidate only. Confirm the isolated target and secure credentials before external changes. Reconcile the actual hosted catalog on an isolated copy before any transfer. Batch 9 requires separate approval.

## Finalization C16 | 2026-12-26

The importer rejects malformed coordinate pairs and invalid PHP ranges before writes. Feed drafts omit invalid pins. Both PostgreSQL constraints were reversed and reapplied in lakbaylink_test, then applied and verified in lakbaylink_dev. No pending migrations. Counts unchanged at 127 published, 27 drafts and two archived. See the [ERD review](docs/DATABASE_ERD.md) for scope and limitations.

Pint passed. PostgreSQL passed all 120 tests (909 assertions). SQLite passed 118 (894 assertions), skipping the two PostgreSQL-specific cases. Chromium passed including a lost response after a committed trip save and a duplicate-safe retry. Next reconcile the acceptance evidence and outstanding operational work. No production actions.

## Owner pause after C15 | 2026-12-26

Last verified implementation is 04e2254. Resume with coordinate and price validation in ImportResearchBatchCommand and SourceCollectionService. PostgreSQL catalog inspection found zero CHECK constraints despite the conceptual ERD. No existing invalid coordinate pairs or negative or inverted price ranges were found in lakbaylink_dev. The generated empty migration was removed before use. Add a forward migration after intake validation, test rollback on isolated data and correct docs/DATABASE_ERD.md. Local acceptance remains open.

Preserve the uncommitted master dataset, owner configuration and finalization files. Do not reimport subsets 01–09. Local catalog remains 127 published, 27 draft and two archived. See C15 for regression results and the [roadmap](docs/IMPLEMENTATION_ROADMAP.md) for Batches 8 and 9. No hosted changes or activation.

## Finalization C15 | 2026-12-26

Separated estimates from dated non-estimated prices. Government links remain evidence and no longer count as operator sites. Regenerated the three research exports. See the [catalog report](docs/REAL_DESTINATION_CATALOG_REPORT.md). No database writes to the catalog. Pint, Chromium, PostgreSQL (118 tests, 897 assertions) and SQLite (117 passed, 887 assertions, one PostgreSQL-only skip) passed. Next address missing database constraints for prices and coordinate pairs.

## Finalization C14 | 2026-12-26

Saved, printed and shared plans distinguish unknown, partial and zero costs. Incomplete estimates no longer show an available balance. Tested removal, unsupported units and private print access. PostgreSQL passed 118 tests (889 assertions), SQLite passed 117 (879 assertions) with one lock test skipped. Pint and Chromium passed. Next correct coverage metrics. PostgreSQL shows 24 estimated and two non-estimated prices among 26 undisputed priced listings. Government directories also inflate website coverage.

## Finalization C13 | 2026-12-26

Reused the CLI import logic for authenticated, session-bound draft previews. Confirmation skips existing listings and ignores publication fields. Dashboard reports exclude previews and unrelated JSON. Photography decisions record the reviewer role and a versioned manifest entry without publishing files. See [administration](docs/administration.md). No real imports, photography decisions or deployments in this batch.

Pint, Vite and 104 PHP syntax checks passed. PostgreSQL passed 117 tests (874 assertions). SQLite passed 116 (864 assertions), with the PostgreSQL lock test skipped. Chromium passed mobile import, photo rejection and sampled opaque text contrast after darkening the Explore separator (initial ratio 3.67). One 1440px loopback run measured load events at 110 ms home, 145 ms Explore and 121 ms My Trips. External browser requests were blocked. This excludes production latency, physical devices and contrast over images. Next check remaining local acceptance gaps before Batch 8. Batch 9 requires activation approval.

## Finalization C12 | 2026-12-26

Added an audited draft editor with stale edit protection. Chromium passed the mobile create and edit flow. Mailjet failure tests cover password reset privacy and resend errors with simulated responses. Live delivery remains untested. Pint and Vite passed. PostgreSQL passed 115 tests (845 assertions), SQLite passed 114 (835 assertions) with one PostgreSQL-only skip. Next finish admin dataset intake and photography review. No catalog or deployment changes.

## Finalization C11 | 2026-12-26

After 5c6eedd, moved the duplicate-title check inside the trip import transaction with an account lock. Chromium verified draft retention after a blocked request and successful retry. DevTools accessibility checks initially found four unnamed controls. Fixed mobile search, guest stop selection and both source selectors. Chromium rerun passed for the sampled roles and routes. This does not certify screen reader or physical device behavior.

Pint and Vite passed. PostgreSQL passed 113 tests (811 assertions). SQLite passed 112 (801 assertions), skipping the PostgreSQL lock test. Renamed ten ordinary guides to lowercase kebab-case, linked them in README and checked 51 local links against tracked paths. No finalization file moves. Next verify remaining operational and security checks, acceptance evidence and deployment prerequisites.

## Finalization C10 | 2026-12-26

After 6ebdea4, added a PostgreSQL transaction lock to the importer. A second connection proved contention blocks writes and report creation while previews remain available. Retrying twice after rollback produced one fixture and one observation. Ambiguous names, stale references, wrong aliases and mismatched ID/slug pairs now require reconciliation. Checked reference names against the local snapshot. No live import.

Importer and admin tests passed on PostgreSQL (27 tests, 261 assertions) and SQLite (26 passed, 251 assertions, one PostgreSQL-only skip). After tightening alias checks, three focused cases passed on each database with 41 assertions. Pint passed. Next expand browser accessibility and interrupted-save recovery coverage.

## Finalization C9 | Resumed 2026-12-26

C8 regression passed on both databases (108 tests, 778 assertions each). Fixed held evidence mutating public fields. Two legacy draft relocation tests failed initially. Preserved their address-only updates. Added visitor notes without inferring amenity matches. [Subset 09](research/reports/reviewed-local-09.json) enriched Park Inn and Pearl Farm in PostgreSQL. Four pending observations, no new destinations or publications. Repeat preview had zero writes projected. Master schema passed with 147 names. The [catalog report](docs/REAL_DESTINATION_CATALOG_REPORT.md) explains the Pearl Farm hold. Its publication, original price, hours and coordinates remain stored. Export shows 127 published, 27 drafts, two archived.

Pint, Vite, isolated Chromium and both regression suites passed after changes (111 tests, 796 assertions per database). Next test concurrent imports and continue recovery and accessibility checks. Production remains gated.

## Finalization C8 | Owner pause | 2026-12-26

Paused after 7cf6562 and the importer file safeguards. Paths are checked before import, reports cannot replace unrelated data and previews cannot replace latest-import.json. Preserved the December 25 consolidated report and transcribed the actual subset 08 console JSON into [latest-import.json](research/reports/latest-import.json). No new import at this checkpoint.

Pint and the importer suite passed on SQLite and PostgreSQL (10 tests, 86 assertions each). PHP syntax checks passed on 105 files. Last full runs were C7, before these file checks. Local PostgreSQL last verified at 156 real records, 127 published, 27 draft and two archived. Subsets 01–08 and the museum photo correction are complete. Do not replay them or bulk-import the master.

Resume only when requested. Keep the local master (145 distinct names), AGENTS.md, tooling changes and owner instruction files intact. Next run full regression after C8, review remaining source conflicts and complete accessibility, recovery and acceptance checks. Batches 8 and 9 remain in the roadmap. No production activation, external infrastructure changes or billing authorized.

## Finalization C7 | Codex | 2026-12-26

After 60a4417, built 34 licensed WebP display copies from 17 checksum-matched originals. The [catalog report](docs/REAL_DESTINATION_CATALOG_REPORT.md) records sizes and regeneration. Chromium confirmed WebP card/detail requests without original JPEG downloads and a localized error when blocked. Corrected foreign estimates to use actual PHP amounts. Failed rate lookups back off for five minutes. Marked historical readiness reports explicitly.

An initial Blade error directive conflicted with Alpine. Switched to x-on:error and reran the four targeted cases (44 assertions). Pint, Vite, Chromium and SQLite/PostgreSQL passed (107 tests, 765 assertions per database). FX responses were simulated. Next review importer file boundaries, remaining source discrepancies and acceptance evidence. No deployment.

## Finalization C6 | Codex | 2026-12-26

After fc8cd3d, routed catalog publication through review, recorded reviewer evidence atomically, blocked disputed, closed and pending duplicate cases, and kept newly collected operating status unconfirmed. Corrected the queue price and removed links to hidden drafts. Batched duplicate lookups. Added a database guard before test setup. Updated README, administration guidance and the local AGENTS.md introduction while preserving owner edits.

The guard refused a file-backed SQLite override, a DB URL and an unapproved PostgreSQL configuration. Pint and Vite passed. An initial queue test hit a file-access error. Direct retry and both full suites passed (105 tests, 754 assertions per database). Isolated Chromium confirmed the queue range and a 404 → 200 → 404 cycle for a sample draft. Checked 24 local links in six documents. The development catalog remains at C5.

Next check original image delivery and fallback performance, remaining review and recovery workflows, outstanding research gaps and documentation before local acceptance. No production changes.

## Finalization C5 | Codex | 2026-12-26

After bc30f85, checked all 17 local destination photos against Commons checksums and license identifiers. Added localized photo credits. [Subset 08](research/reports/reviewed-local-08.json) ran locally, correcting the National Museum listing and publishing the separate Museo Dabawenyo Event Center. MuseumMediaSeeder moved two photos while retaining row IDs. Database and export confirm 127 published, 27 drafts, two archived. Repeat preview matched both, no new listings, updates, observations or publications. Six hour rows and a price can replay. Local master now holds 145 distinct names. Master and subset passed schema validation.

Pint, Vite, SQLite and PostgreSQL passed (105 tests, 740 assertions per database). Isolated Chromium passed including keyboard access to photo credits. See the [catalog report](docs/REAL_DESTINATION_CATALOG_REPORT.md) for sources and limits. Next verify remaining media identities, performance and browser review workflows. No activation or external changes.

## Finalization C4 | Codex | 2026-12-26

After 6561df3, fixed literal searches with filters, account-specific bookmark state, mobile research overflow and small terracotta text (calculated contrast on ivory rose from 3.37 to 5.88). Provisioning now creates verified accounts with roles atomically and refuses existing addresses. Production requires reviewer MFA enrollment and blocks removal. No production action.

Pint, Vite and final SQLite and PostgreSQL runs passed (104 tests and 729 assertions each). An earlier run overlapped a detail-template edit and failed twice. Both clean reruns passed. Isolated Chromium verified keyboard bookmarking and reload, comparison, search and language switching, mobile layouts in en/fil/ceb, traveler denial and verifier queue, research, sources and updates at 360/1440. Production MFA tested in PHPUnit only.

Next audit evidence and photo rights, browser publication and recovery flows, remaining accessibility, performance and documentation. Local acceptance remains open. Keep the C2 catalog baseline and the Batch 8 and 9 gates.

## Finalization C3 | Codex | 2026-12-26

Local changes after e5ac0b4 cover city checks, feed eligibility, proposal review, guest budgets and explicit single-draft saving, plus Explore map failure states in three languages. See [architecture findings](docs/ARCHITECTURE_AUDIT.md). Moved the stale ignored public/hot marker to storage/app/vite-stale-hot. No catalog import or deployment in this pass.

Pint and Vite passed. Before the final proposal guard, SQLite and PostgreSQL each passed 100 tests (686 assertions). After the guard, SourceCollectionAndMfaTest passed on both (7 tests, 53 assertions each). Isolated Chromium with external requests blocked passed layouts at 360/768/1440, map retry and no coordinates, detail navigation, guest pricing, login without upload and saving only the chosen draft. No live map tile or physical device claim.

Next verify recommendation intent, remaining browser workflows and catalog evidence. Continue architecture and documentation review before local acceptance. Batches 8 and 9 remain gated.

## Finalization C2 | Codex | 2026-12-26

After 13d71d5, imported reviewed subsets 03–07. Across all seven imports PostgreSQL gained 63 new destinations and one existing draft became public (Isla Reta). Confirmed 126 published, 27 drafts, two archived, 155 real total. All 64 publications have accepted observations (106). Each subset passed JSON Schema validation. Repeat previews matched 64 without new listings, destination updates, publications, observations or invalid records. Hours and amenity upserts can still replay. No external publication.

Reconciled the local master (143 distinct normalized names) with reviewed subsets. Preserved prior observations and held pending recommendations. The master includes pre-existing owner edits. Refreshed research/exports. Importer distinguishes government and secondary evidence, retains price units and avoids treating split service as continuous hours in v2. Admin source types updated. Pint and 18 targeted tests passed (174 assertions before secondary-source classification, 175 after).

Both full suites passed 99 tests and 673 assertions each (SQLite in memory and isolated PostgreSQL lakbaylink_test). Next, audit architecture and remaining workflows. Investigate missing geodata, photos, access and transport details. Verify fallback behavior for unknown fields. See docs/REAL_DESTINATION_CATALOG_REPORT.md. Keep all staging and production restrictions in effect.

## Finalization C1 | Codex | 2026-12-26

Reviewed-local-02 added four listings and seven observations. PostgreSQL now has 74 published, 28 draft and two archived real listings. The 12 new publications across both reviewed subsets have accepted observations. Second preview returned four matches and no inserts, destination updates, new observations or publications. All 16 limited Wikidata searches completed. Two matches and one hold, no API publications. See docs/RESEARCH_API_EVALUATION.md.

Remaining category gaps are dining 12, cafés 7, beaches 11, hotels 7, stays 6, nature 1, culture 4 and recreation 3. Check operator and institutional evidence next. Royal Mandaya domain, Hotel Tropika status, Matina Swiss Deli address and Dusit Gourmet branch remain unresolved. Keep production gated under docs/finalization/04_ACCEPTANCE.md.

## Finalization B2 | Codex | 2026-12-26

Starting from 6291b01, added opt-in Wikidata discovery and fixed replay counts and destination verification timestamps. Local PostgreSQL import of research/reports/reviewed-local-01.json inserted and published eight independently reviewed listings with ten source observations. PostgreSQL confirmed 70 published, 28 drafts and two archived. A repeat preview matched eight with zero new listings, destination updates, observations or publications. It still proposes seven hours upserts and one amenity upsert.

Research and admin tests passed (28 tests, 219 assertions). After the city suffix fix, all ten discovery tests passed. Live evidence is in docs/RESEARCH_API_EVALUATION.md. Continue primary-source checks and record remaining geographic gaps. Do not bulk-import the unreviewed master. Minimum publication gap is 55. Batch 8 preparation follows local acceptance. Batch 9 activation and live verification require owner approval.

## Finalization B1 | Codex | 2026-12-26

After fe85b20, tightened publication in ImportResearchBatchCommand and documented it in research/schema/README.md. Nonlegacy publication requires R-initial, explicit open status and a qualifying recommendation. Other campaigns skip non-draft matches. Keep automated input separate from trusted campaign files. The importer trusts campaign metadata and cannot verify sources itself.

Pint and 16 targeted tests passed (161 assertions). PostgreSQL preview fell from 27 to 25 proposed publications. Hotel Tropika and The Royal Mandaya Hotel have unconfirmed operation. No writes. See docs/RESEARCH_API_EVALUATION.md for provider screening. Next, verify the proposed records against primary sources and reconcile legacy identities before any import. API adapter, live checks, architecture review and final QA remain open.

## Finalization A1 | Codex | 2026-12-26

Local development resumed from f883371. External services and production remain deferred. Follow docs/finalization/00_START_HERE.md. Preserve the existing uncommitted tooling and master dataset edits.

- Verified PostgreSQL 18.6, 13 migrations applied, 62 published, 28 draft and 2 archived real records. Baseline SQLite suite passed 85 tests with 613 assertions. Playwright and DevTools responded to tab listings only.
- ImportResearchBatchCommand now rejects unsupported city slugs and conflicting address or catalog cities. ResearchImportAndExportTest and AdminVerificationTest passed 15 tests with 151 assertions. Pint passed.
- Master v2 dry run only. Of 100 records, 19 matched, 79 would insert and two lack usable addresses (D’ Bread Maker and KNTO CINCO). No catalog writes. Verify branches, access, sources and publication decisions before importing. The 27 projected publications are unverified.
- Next B1. Reconcile legacy batches and master identities, separate automated discovery from reviewed publication, evaluate providers under 02_RESEARCH_API.md. Architecture audit and browser QA remain open.

## Latest verified baseline

- Branch `main`. Completed **External Research Batches 01–10 + Consolidated Master Research (`lakbaylink_master_research.json`, campaign `R-initial`)**, standardized **Research Dataset Schema v2.0**, upgraded idempotent **Research Importer** (`--dry-run`, `--report`, media manifest separation, discovery-lead skip, `enrich_only`, lookalike-domain hold protection, `pricing_observations`), and added **`lakbay:export-research-backlog`** (generating `catalog_snapshot.json`, `research_backlog.json`, and `coverage_gaps.json` in `research/exports/`).
- **API-Independent Architecture Confirmed:** Zero mandatory commercial places API dependencies (`geoapify`, Google Places) exist in `app/`, `config/`, or `routes/`. PostgreSQL remains the authoritative destination catalog.
- **Sample Data Isolation & Real Catalog Status (`lakbaylink_dev`):** `Destination::scopePublished()` excludes `is_sample_data = true` outside automated tests. Out of **92** real Davao & Samal candidates: **62** verified real destinations are **published** across all 8 categories (`cafes: 12`, `dining: 9`, `nature: 9`, `beaches: 8`, `hotels: 8`, `recreation: 7`, `culture: 6`, `stays: 3`), **2** confirmed permanently closed properties (`Marco Polo Davao`, `Bluejaz Beach Resort & Waterpark`) are **archived**, and **28** unresolved/secondary-source/conflict-hold candidates remain in **`draft`**. Geographic split: `davao-city` (**45** published / **19** draft), `samal-island` (**17** published / **9** draft). **9** published real destinations now have authorized CC-licensed photos (Batch 09 *Pearl Farm Beach Resort* CC BY-SA 4.0 attached; 3 regional collection photos stored separately in `public/images/collections/` with `CREDITS.json`). `0` local admin accounts exist yet (`php artisan lakbay:create-admin <email>`).
- **Admin Research Dashboard & Stale-Evidence Fix:** Added `/admin/research` (`ResearchCompletenessService`, `AdminController::research`, `POST /admin/research/export` with audit logging) displaying measured completeness, category targets vs actuals, geographic split, disputed records, stale evidence (fixed Carbon 3 signed `diffInDays` bug using `Carbon::parse()->lt(now()->subDays($staleDays))`), photography storage usage, coordination file status, and recent import reports.
- **Research Coordination Deliverables:** `research/schema/lakbaylink-research.schema.json`, `research/schema/lakbaylink-research.example.json`, `research/schema/README.md`, `research/exports/catalog_snapshot.json`, `research/exports/research_backlog.json`, `research/exports/coverage_gaps.json`, and per-batch import reports in `research/reports/`.
- **Regression Baselines:** Targeted `ResearchDashboardAndApiIndependenceTest` (verifying RBAC, stale-evidence detection, and `Http::preventStrayRequests()` API independence across `/`, `/explore`, `/compare`, `/my-trips`, `/destinations/{slug}`, `/api/interpret`), `ResearchImportAndExportTest`, and `AdminVerificationTest` passed on SQLite (`phpunit.xml` → **16/16 · 169 assertions · 4.57s**) and PostgreSQL 18 (`phpunit.pgsql.xml` → **16/16 · 169 assertions · 6.21s**). Pint passed on modified PHP files. Prior full-suite baseline: **75/75 · 492 assertions** on both engines.
- **Browser Verification (Deferred):** Playwright execution, multi-viewport screenshots, and automated browser accessibility audits are deferred per owner directive until separately authorized (recorded as **pending**, not passed). Prior baseline script `tests/playwright/verify-refinement.mjs` is preserved intact.
- Local SQLite tests use in-memory SQLite (`phpunit.xml`). Local PostgreSQL uses `lakbaylink_dev` and isolated `lakbaylink_test` (`phpunit.pgsql.xml`). Preserve local settings.
- Local verified test tourist account provisioned in `lakbaylink_dev`: `traveler@lakbaylink.test` (via `php artisan lakbay:create-local-traveler`, refuses non-local DBs; password never committed).
- Prior Neon production database acceptance in `docs/FINAL_ACCEPTANCE_REPORT.md` and `docs/DEPLOYMENT_GUIDE.md` recorded 13 applied migrations, 53 tables, 67 real tourism drafts, zero published real destinations and no demo data. No live Neon changes made in this batch.
- Mailjet HTTPS transport implemented for Render Free; FreeDNS work remains suspended. Public deployment remains paused pending owner authorization.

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
