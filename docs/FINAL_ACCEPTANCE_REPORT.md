# LakbayLink — Final Acceptance Report

## 27 December 2026 · Android background and closed-app delivery

Release 109a848 includes efc5509. Render Free and Firebase Spark, ₱0 mandatory monthly cost. Keep the dedicated sender JSON in the Render secret file firebase-fcm.json. Never commit it. The web process initially returned 503 on device registration. Startup now stages that file outside the web root with root ownership and read access for the Apache group. Registration returned 204 on retest. Migration 18 adds push_devices with encrypted tokens and account deletion cascade. Both release commits passed CI. Local PHP suite passed 156 with 3 skips.

| Expected behavior | Result | Evidence |
|---|---|---|
| Show an alert for a new trip-sharing event with the installed app hidden | Pass | With the debugger detached, Android reported the WebAPK hidden. Desktop QA revoked a temporary trip link. Android recorded one new alert and the owner confirmed receipt. |
| Wake the worker after the app closes | Pass | After dismissal, no LakbayLink pages, WebAPK activities, active alerts or running site worker remained. A second desktop revocation woke the worker and produced an Android notification with no WebAPK activity. |
| Open the matching inbox entry | Pass | The owner tapped the second alert. The phone opened /notifications in standalone mode and displayed Trip sharing stopped. |
| Honor opt-out | Pass | DELETE returned 204. Device row, local alert preferences and browser subscription were absent. Another revocation produced no native alert. |

Earlier attempts with provider acceptance alone did not establish display. The passing cases used actual production events. Direct delivery for each other event type, force-stopped Chrome and offline delivery were not tested. Only processes configured with sender credentials can send push. The separate scheduled maintenance runner has no sender secret. Existing inbox and email paths remain. Users with foreground-only preferences can opt in by switching device alerts off and back on.

One production QA account created, one deleted, none retained. Verified no associated device, trip, day, session, role or reset token remained. No QA uploads. Audit history preserved. Three original accounts and 156 destinations remain. Public home, registration, worker and health returned 200. The guest inbox redirected to login.

## 27 December 2026 · Public accounts activated

Supersedes the earlier browse-only checkpoint. Render confirmed 97849e5 live with public access and the staging password removed. No application or dependency changes. Anonymous home, Explore, registration, login, recovery and health returned 200. Account, admin and business redirected to login. Email verification, staff MFA and vendor review remain in place.

A fresh QA traveler received the genuine Mailjet reset via Gmail. The submitted link changed the password once, invalidated the prior session and failed on reuse. Old login failed and new login succeeded with an HTTP-only secure cookie. One reset audit entry was recorded. The isolated 45-assertion recovery test passed including 61-minute expiry. Production returned the five-per-minute request limit and remaining counters. No live expiry wait or 429 saturation test. Login and reset submission limits are ten per minute in routes.

Created 1, deleted 1, retained 0. No files or listings submitted. Verified no QA role, session, token or account remained. Preserved audit history, 3 existing accounts, 127 published destinations, 27 drafts and 2 archived.

Android Chrome confirmed denial, manual recovery with a route, two-touch zoom from 16 to 18 and return to beach search with the Samal filter. Owner installed and opened the PWA. Android WebApkActivity and standalone display mode confirmed. Chrome reported denied before installation. In the installed app permission requests returned default with no visible prompt or grant. No native alert displayed. In-app inbox remains available. TalkBack installed but inactive and untested.

Sunday collection pending at the morning check. After 17:57 Manila on 27 December, correlate the scheduled GitHub maintenance event with Operations and source jobs. Confirm the maintenance role, no duplicate jobs or discoveries, pending review for new proposals and no changes to published records from collection. Baseline 3 pending proposals, no Sunday jobs and latest published record update 26 December 03:38:20 UTC. No manual dispatch or publication.

## Historical acceptance evidence

## 27 December 2026 · Browse mode restored

Application release 97849e5 is live. This entry supersedes earlier readiness and cleanup counts. Public home, health, Explore and notification worker returned 200, admin redirected (302), registration stayed gated (503) and the deleted QA destination returned 404. Keep registration gated until a controlled QA mailbox reset link is redeemed and login with the new password succeeds. Never use the owner's account for this check.

Production QA accounts created 3, deleted 3, retained 0. Removed three applications, proofs, one destination, trip, bookmark and associated QA access. No remaining operational QA records identified. Required audit and aggregate activity history preserved. Baseline 3 users, 156 destinations and 2 existing applications preserved.

## Production acceptance · 27 December 2026 Manila

Render Free service lakbaylink-staging-c21 in Cris's workspace deployed [97849e5](https://github.com/JhonnCris/LakbayLink/commit/97849e5) after [CI](https://github.com/JhonnCris/LakbayLink/actions/runs/52030408972). This assessment supersedes earlier incomplete email and device results. No change was needed for rows without a documented correction. Pass applies only to the stated evidence.

| # | Requirement | Result | Evidence, correction and residual effect |
|---|---|---|---|
| 1 | Authentication | Blocked in part | Live Android registration, verification and login succeeded. Both QA staff enrolled and passed TOTP. Password reset completed locally, production reset link redemption outstanding. |
| 2 | Authorization | Pass | Production verifier received 200 for queue and updates and 403 for accounts, business and operations. Verified middleware now guards private trips and bookmarks. |
| 3 | Validation | Pass | Pending duplicate blocked. Unconverted JPEG rejected and PNG accepted. Server validation remained active. |
| 4 | Transactions | Pass | Business review transaction and row locks produced one approved ownership, publication and verification. |
| 5 | Throttling | Blocked in part | Login and registration limited to 10/min, recovery 5/min, selected APIs 60/min. No production saturation test. |
| 6 | Error handling | Blocked in part | Live research page returned 500. Replaced Alpine-incompatible GLOB_BRACE with extension filtering. Two targeted tests and authenticated live 200 on retest. Cold starts can still delay requests. |
| 7 | Automation | Pass | SQLite 153 passes plus 3 platform skips, targeted PostgreSQL 39 passes, final CI green. |
| 8 | Secrets | Pass | Example env templates only tracked. Docker allowlist, public document root and startup debug guard inspected. No secrets in evidence. |
| 9 | Dependencies | Pass | Two advisories resolved by updating Carbon 3.16.1 to 3.17.0. Production Composer and npm audits clean. |
| 10 | Migrations | Pass | Rehearsed adding and dropping the nullable read timestamp in restored database. Applied only that migration to Neon. 17 total and web update permission confirmed. |
| 11 | Logging | Blocked in part | Staff audit entries, operations view and Mailjet events confirmed. No independent uptime alert test. |
| 12 | Performance | Blocked in part | Representative catalog SQL under 1 ms. Protected requests sometimes took over 10 seconds. No production concurrency benchmark. |
| 13 | Caching | Blocked in part | Inbox responses private and no-store, static assets fingerprinted. No multi-instance cache exercise. |
| 14 | API documentation | Blocked in part | Internal routes and test contracts available. No comprehensive external API contract verified. |
| 15 | Accessibility | Blocked in part | Axe and browser name/contrast checks passed sampled screens. TalkBack untested. |
| 16 | Responsive UI | Pass | Physical 360 px saved place, trip and inbox plus desktop browser checks. |
| 17 | Recovery | Blocked in part | Encrypted Windows CurrentUser DPAPI backup of public schema outside Git. Restored locally after excluding Neon-only pg_attver column storage metadata from replay. Recovered 3 users, 156 destinations, 2 applications, 16 pre-release migrations. Not a role, scheduler or offsite backup. |
| 18 | Rollback | Blocked in part | Render rollback available. Prior code tolerates nullable column. Restore browse mode first, roll back image if needed, retain read timestamps. No live rollback exercise. |
| 19 | Code review | Pass | Reviewed account routes, business workflow, notification access, research, map, dependencies and Docker runtime. Added worker to allowlist, excluded demo seeder, verified worker HTTP 200. Tests and docs retained outside runtime. |
| 20 | Security tests | Blocked in part | MFA, role boundaries, verification and ownership tests passed. No independent penetration assessment. |
| 21 | Relational integrity | Blocked in part | 55 primary, 57 foreign and 24 unique constraints, two checks and no unvalidated constraints. Join tables reviewed. No exhaustive BCNF proof. |
| 22 | Indexes and plans | Blocked in part | Unique slug scan 0.014 ms, catalog top-N 0.097 ms. Synthetic 100k trip rows, no-match revocation lookup 12.028 ms sequential versus 0.109 ms indexed. No live trips at baseline. Reassess user_id and share_revoked_at index as volume grows. |
| 23 | Concurrency | Pass | PostgreSQL contention tests and live pending-key duplicate prevention passed. |
| 24 | Cross-role acceptance | Blocked in part | Live QA traveler and owner used the same registered account. Admin requested changes, owner resubmitted, admin approved, notice appeared and guest detail returned 200 inside restricted window. A subsequent listing revision was rejected and the owner notified. Research proposals left pending. |
| 25 | Privacy | Pass | Private QA evidence and sessions isolated. No real origin in external handoff or report. Android blocked alert setting respected. |
| 26 | Integrations | Blocked in part | Owner confirmed all eight QA emails in Gmail Spam. Live signed verification completed. Older 550 rejections remain failures. Sunday automated collection still needs observation. |
| 27 | CI and deployment | Pass | GitHub CI passed and Render confirmed release. Authenticated research page retested. |
| 28 | Data accuracy | Blocked in part | 127 published, 27 draft, 2 archived. 98 reviewed markers and 29 search fallbacks. Area centers are not entrances. |
| 29 | Android | Blocked in part | Chrome search, keyboard, filter, pagination, panning, GPS, driving, walking, manual start, 22 walking steps, native Maps destination handoff, offline/online check, registration, save, trip and mark-read passed. Precise-origin handoff excluded. Zoom not independently measured. Physical denial, filter restoration, TalkBack, installation and native alert display not fully verified. |
| 30 | Costs | Pass | Existing Free service and local routing preserved. No paid resources added. Idle spin-down and provider limits remain. |

Blocked in part means the observed subchecks have the results shown and the remaining checks lack evidence. Self-service deletion passed locally and remains unverified in production. Research decisions were left to staff on real data. Android follow-up should cover denying GPS then choosing a manual origin, pinch zoom, returning to filtered results, TalkBack, installation and allowing a device alert. Route estimates exclude live traffic and ferry guidance.

## Historical evidence

## Email and account acceptance · 27 December 2026 Manila

**Production account activation remains blocked.** The eight isolated Mailjet tests used one authorized mailbox, QA subject lines and temporary account data. The provider reported sent for registration, verification resend, password recovery, business submission, revision, approval, rejection and admin review. The recipient confirmed registration in Gmail Spam. Other folder placements remain unconfirmed. The three previous 550 5.7.1 policy rejections were blocked as likely unsolicited mail and were not retried. The current sender configuration and one mailbox cannot establish delivery to all recipients.

Delivery tests used isolated credentials and the application's notification classes. Links in those messages cannot complete production actions. Separate local Chromium tests completed signed verification, reset, login and account deletion using captured links. An email text header replaces the broken framework image observed in the registration screenshot. Verified template rendering locally without another delivery.

The account inbox derives recent events from existing records with one read timestamp per user. It includes account changes, trip link revocation, saved place publication changes, business reviews and staff queues. Mailjet submission failures remain independent of business decisions. Unverified users retain discovery, account and resend access. Private trips and account bookmarks require verification. The production browsing gate remains in place.

Device alerts are opt-in, per browser and account, with a generic message and a visible-page check every two minutes. No remote push service or background subscription. Denied permission tested directly. The granted path used a real service worker with simulated permission and display, including duplicate suppression and disabling. Native desktop display and physical Android remain unverified.

SQLite 153 passed, three platform skips. PostgreSQL 39 passed including platform cases. Browser vendor, review and publication workflows passed. Axe reported no tested WCAG violations on registration, recovery, account or the mobile and desktop inbox. Vite and Pint passed. QA accounts were confined to disposable stores. Local PostgreSQL test users, applications and destinations ended at zero. No production accounts, data or access changes. No new operating cost.

## Independent acceptance · 27 December 2026 Manila, before Sunday collection

**Keep browsing access unchanged. Full account release blocked.** Tested from main at 6dcf493 with existing local edits. GitHub CI succeeded for that commit and 4199902. Only documentation differs between these commits. Render inventory did not show this service. Last recorded deployment was 4199902. Live JS, worker and graph asset names matched the local manifest, CSS differed. Exact deployed revision remains unconfirmed.

| Workflow and expected result | Actual evidence | Status |
|---|---|---|
| Guest discovery should preserve search and expose only published records | Live Chromium search, page two, all pages via HTTP, 127 distinct cards. Local browser covered filters, comparison and preferences. Back restored the museum query. | Pass within coverage |
| Map should open directly and route from consented GPS or manual origin | Live 390 and 1366 px, simulated origin to National Museum. Drive 191 m about 1 min, walk 606 m about 9 min. Two driving instructions expanded. Manual mobile pin gave 67 m. | Pass |
| Errors should offer recovery without inventing routes | Denied or 600 m accuracy offered manual input. Out-of-region start showed no connection. Blocking graph download exposed Retry and Google Maps. Road tests cover restrictions and no inter-island ferry. | Pass |
| Google navigation, exploration and reviews should open externally | Live links targeted /maps/dir/, /maps/@ and /maps/search/ in new tabs. External app handoff and results unverified. | Pass for links, blocked for device |
| Registration, verification, logout, recovery, new password login and deletion | Isolated Chromium followed signed and reset links from captured mail, returned to login, deleted account, zero users. Live registration and recovery returned 503 by design. | Pass isolated, blocked live |
| Traveler should manage private trips, saved places and preferences | verify-map.mjs covered guest import including interrupted responses, bookmarks and language. TripPlanningTest covered ownership, reorder, budget and share revocation. No separate general profile editor verified. | Pass for tested paths, blocked live accounts |
| Business owner should need verification and review before publication | Isolated registration redirected unverified owner to Account. Fixture verification and role setup preceded private proof review, approval, revision, resubmission and guest visibility. Separate rejection showed applicant feedback. BusinessManagementTest covered competing claims and non-owner denial. | Pass isolated, blocked live |
| Verifier should review evidence and control publication | Browser import created draft despite publish recommendation, photo rejected, draft edited, separate listing changed from 404 to 200 after approval, then unpublished. | Pass isolated |
| Admin should authenticate with MFA and control access | Separate browser enrollment issued recovery codes, next login challenged and accepted TOTP, accounts returned 200. Suspend then reactivate produced one then two audit entries. Guest redirected live. Production enforcement and recovery reuse covered by SourceCollectionAndMfaTest. | Pass isolated, blocked live staff acceptance |
| Research should require review | SourceCollectionAndMfaTest covered drafts and proposals. Maintenance role lacks destination UPDATE and publication INSERT. Three live proposals pending, one completed collection job. GitHub schedule succeeded Dec 26, four daily completion records predate that trigger. Sunday execution still unobserved. | Pass review boundary, blocked weekly proof |
| Verification, reset and vendor mail should reach inboxes | Mailjet history confirmed three soft bounces with 550 5.7.1. No resend pending deliverability review. Local notification assertions and captured links cannot establish inbox placement. | Fail for prior Gmail delivery, blocked fresh delivery |
| Responsive and accessible controls | Browser suite checked control names, contrast, errors and overflow across public and staff pages, including 360 and 1440 px. No physical device or screen reader result. | Pass sampled layouts |

### Evidence and limitations

- Live PostgreSQL had 156 unique slugs, no sample or soft-deleted destinations. Local development had 12 extra samples. Of 127 published, 98 matched live markers, name/address fingerprints and all 88 distinct OpenStreetMap objects queried via Overpass. Nine entrances, 29 points, 45 area centers and 15 venue references. Shared sites and centers do not establish storefront or road access. Twenty published rows had raw coordinates, 19 linked to reviewed overrides and disputed Pearl Farm used search. All 29 fallback cards had populated targets. Search accuracy and incomplete real addresses remain uncertain. The other 29 were 27 drafts and two archived records, all without raw pins.
- TLS 1.3 verified with explicit CA bundle. All 16 migration names matched. 57 public foreign keys, no invalid indexes or unvalidated constraints, no orphan saves or duplicate city/name groups. Category and amenity joins, status/city and status/category indexes, unique pending claims, review transactions and row locks supported the tested paths. No measured bottleneck warranted schema changes.
- First live HEAD returned 502, subsequent GET / and /up returned 200. HSTS and secure HttpOnly SameSite=Lax session observed. Only example env files tracked. Hosted runtime configuration and billing were not independently visible. No paid changes. No traffic, closures or ferry service included.
- PHPUnit SQLite 149 passed, 3 skipped, 1,364 assertions. PostgreSQL business and research suites 31 passed including those three, 385 assertions. Node road tests 2 passed. Browser checks used temporary databases. Account controls passed after opening the collapsed Manage section in the test. No product code correction or deployment.
- Eight temporary browser accounts across five isolated databases, all removed, none retained. One deleted via UI, seven discarded with their stores. Aggregate audit evidence above. PostgreSQL test users, applications and destinations ended at zero. No new application uploads remained. Live accounts stayed at three, destinations at 156, no live QA accounts or listings. Browser traffic may leave normal sessions and analytics. No legitimate data cleanup performed.

Android acceptance remains deferred. Check touch pan and zoom, permission denial and precise GPS, manual origin, both travel modes and directions, loss of connectivity and retry, Google Maps handoff, Back with filters and scroll, and trip persistence after reopening.

## On-device directions · 27 December 2026

Render Events confirmed `4199902` after [CI 52015878823](https://github.com/JhonnCris/LakbayLink/actions/runs/52015878823). The production map returned 98 reviewed pins. The database retained 127 published, 27 draft and 2 archived records with matching IDs and slugs. Guest admin access redirected and health returned 200.

At 390 and 1366 px, the live National Museum entrance preview showed an estimated 1.5 km drive from a simulated origin. Switching to walking redrew the route. Nearby clusters no longer covered the start. Closing directions restored the pins and cleared the origin. The initial live build also passed the Museo Dabawenyo Event Center search, route, gallery, trip and Back checks. No road journey, live traffic, native navigation or physical-device result is implied.

Local tests covered denied and imprecise GPS, manual origin selection, failed and delayed road downloads, a map tile outage, address-only fallback, one-way roads and turn restrictions. Rendered routes passed automated axe checks. Driving and walking connected Club Samal to Hagimit Falls in the graph. A mainland-to-island request returned no route. Road coverage and access can change. Keep Google navigation available for unsupported trips.

## Previous public map · 27 December 2026

Render confirmed `2429ab8` live after [CI](https://github.com/JhonnCris/LakbayLink/actions/runs/52011529139). A read-only Neon comparison matched 127 published, 27 draft and 2 archived records by ID, slug and status. The live map returned exactly the 93 reviewed coordinates. The 34 address-only listings remain visible without invented pins.

Fresh Chromium sessions at 390 and 1366 pixels loaded live tiles and a destination preview. Both saved a temporary browser-only stop and returned to the same URL, scroll position and photo. Explore showed 11 clusters at the initial desktop zoom and the first category reduced 93 places to 13. The old café page 2 link returned nine cards. Green Coffee Marfori displayed the address fallback. Guest admin access redirected. A draft preview and archived detail each returned 404.

Local checks covered panning, zoom, blocked map assets, simulated opt-in location, browser history, keyboard selection, comparison and guest planning. Browser tests checked the external route URL and origin without submitting a real journey. Android hardware, native navigation and field checks remain pending. See the progress checkpoint for suite totals.

## C21 guest release on the LakbayLink domain · 27 December 2026

The public guest release at https://lakbaylink.ddnsfree.com passed [CI](https://github.com/JhonnCris/LakbayLink/actions/runs/51966347201). Render reported `f5c9a58` live. The old landing page depended on collections and the hosted database has none. The replacement selects eligible published places directly. It offers a searchable location selector, category links, featured galleries, city views, experiences, trip planning, sources and credits.

- **Passed locally.** PostgreSQL 146/146 with 1,336 assertions. SQLite 143 passed with 1,310 assertions and three skips. Larastan level 5, Pint, Vite, both Docker access modes and Playwright passed. The Filipino heading assertion was updated and both suites reran. All 46 local homepage links and 127 unique detail pages passed. Gallery controls supported tap, Enter, swipe and arrow keys at 390 and 1366 px.
- **Passed on the public domain.** Anonymous navigation, location filter, search, pagination, comparison, gallery controls and browser-local trip persistence worked at phone and desktop sizes. A clean session found no Basic challenge. Two nonpublic examples returned 404. Staff login required MFA, then opened Business review, Operations and Photography. Logout restored the sign-in gate. Registration and recovery returned 503 as intended. Canonical and Open Graph URLs, robots and 129 sitemap entries passed. Axe reported no homepage violations at six local widths and at 390, 768 and 1366 px on the live site. Physical Android and TalkBack testing remain pending.
- **Performance.** Five HTTPS document requests per route returned 200. Median time to first byte was 505 ms on the homepage and 995 ms on Explore. Median Explore transfer completion was 1.023 s. The earlier restricted-host result of 3.766 s used different access and network conditions. These samples do not measure cold starts.
- **Integrity.** Neon retained 127 published, 27 draft and two archived listings with the same ordered ID, slug and status fingerprint. All 126 undisputed records matched their reviewed source fingerprints. Pearl Farm retained its dispute and original fallback. Image coverage rose from 9 to 21 of 127 places (7.09% to 16.54%). Sixteen additional Commons photos passed 32 deployed variant hash checks. All 33 source, license and destination associations matched the report. One image uses CC0, three use CC BY and 29 use CC BY-SA. No Maps photo was licensed through this work. Of 106 remaining listings, 64 returned no Commons candidate or independently confirmed license, 25 had insufficient identity or rights evidence and 17 have individual issues. Manual Maps checks remain incomplete. No unresolved image was substituted.
- **Partial.** [GitHub scheduled run 51972189830](https://github.com/JhonnCris/LakbayLink/actions/runs/51972189830) passed on Saturday at 16:02 UTC. Four completed operations were already present from 09:44 UTC. No duplicate task rows appeared. Fresh scheduled processing and Sunday collection remain to be observed. Account email is still blocked. Recovery remains deferred.

## C21 public browsing release 180fea7

The owner authorized browsing while account services remain unavailable. Render activated 8986545 after CI 51947947317 passed. SQLite passed 138 tests with 3 skips (1,273 assertions). Isolated PostgreSQL passed all 141 (1,299 assertions). Pint and changed-file static analysis passed. Local Docker checks covered both restricted and browsing modes.

- Clean Chromium reached the public home, Explore, text search, published detail and About without an HTTP authentication prompt. Draft and archive requests returned 404. Login and dashboard redirects excluded private pages from indexing. The HTTPS canonical and Open Graph URLs matched. Robots advertised a 129-URL sitemap covering home, Explore and 127 listings.
- At 390 and 1366 pixels, guest search opened the matching detail and a named trip persisted on reload. Automated axe WCAG 2.0/2.1 A and AA checks found no violations on home, search results, detail and guest trips. This does not cover spoken navigation.
- Staff sign-in required MFA. Business review opened, Operations showed four maintenance completions without horizontal overflow at either width, and logout restored the login redirect. Guest signup and password recovery returned 503 by design. New tourist or vendor accounts and end-to-end email delivery are outside this release.
- On 8986545 five warm public Explore requests took 898, 849, 802, 826 and 868 ms. Median 849 ms compared with 3,766 ms under the earlier restricted configuration. Access and network conditions differ. Five more requests on 180fea7 took 842, 986, 820, 994 and 791 ms (median 842 ms). These figures do not predict cold starts.
- Touch testing found a destination link intercepted Apply filters. The isolated browser fixture reproduced this before the fix. Commit 180fea7 isolates the results and lets the filter overlay stack above cards. CI 51951494457, production asset build, Pint and the Playwright suite with filter submission at 360, 768 and 1440 pixels passed. Live Chromium at 390 and 1366 pixels navigated to page two, applied the Samal filter and verified all nine displayed locations. No page errors. A second clean session after deployment passed public pages, account restrictions, sitemap, cookie and metadata checks.
- GitHub reported an active workflow on main, the enabled flag and zero scheduled runs. The timer remains unverified. Runs 51946574354 and 51930820424 were manual. Replay skipped four completed tasks. The controlled source run left one completed job and three pending proposals, with no duplicate job. Publication requires separate administrative review.

## C21 operator monitoring and email acceptance 8f3b312

CI 51946496158 passed. Local PHP selection 38 passed, 2 skipped, 265 assertions. Pint and level 5 analysis of changed PHP files passed. Manual protected dispatch 51946574354 succeeded. Direct restricted operator run extracted one of two nodes and staged summary, telephone and URL for listing 25. Replay left one completed job. All 127 published, 27 draft and 2 archived records matched prior checksums. Gmail returned 550 5.7.1 suspected unsolicited mail on hosted registration, hosted reset and isolated release-image approval notification. No confirmed inbox receipt or hosted approval. No automatic schedule evidence yet.

## C21 research retry checkpoint 24a39ba

Reproduced two duplicate proposals on a retry and repeat work after partial source failure. Both regressions now pass. Focused maintenance and collection suite 11 passed, 101 assertions. Broader prior run 36 passed, 2 skipped. Changed files passed level 5 analysis and Pint. Six gated warm Explore requests on e22921c took 3675 to 3874 ms, median 3765.5 ms. No additional optimization based on these samples. Local 24a39ba image 52776edd8781 had 165 packages and zero Critical or High findings. Render matched package and Expat hashes but full image digest remains unconfirmed.

## C21 Explore release e22921c

Discovery suite passed 32 tests and 224 assertions. Maintenance and research selection passed 36 with 2 skipped and 251 assertions. Discovery Larastan level 5 and Pint passed. Isolated production guest, draft denial, protected redirects, SEO endpoints and restricted asset checks passed. Same PostgreSQL fixture before/after gave 19 to 17 queries for Explore and 17 to 13 for partial results. Filtered category and text cases stayed at 17. Warm hosted Explore 4026 to 3879 ms, gated static 1528 ms, health 319 ms. Chromium TTFB 3866 ms versus prior 3694 ms, transfer 36 ms and another 3075 ms to DOMContentLoaded. Sample variation prevents claiming a sustained speedup. Admin and business redirected guests to login. Four maintenance completions remain recorded.

## C21 restricted runtime 24c3aba

Fresh isolated production browser passed home, Explore, search, published detail, draft 404, protected redirects, robots and sitemap. Restricted image denied anonymous root and asset access. Hosted guest behind the gate reached login for admin and business. Warm Explore measured 4008 ms on 6399074 and 4026 ms on 24c3aba. Health 309 ms, gated static 1512 ms. Chromium TTFB 3694 ms, transfer 33 ms, DOMContentLoaded another 3485 ms with external assets filtered. Local kernel 144 ms including 54 ms across 28 queries. Local warm public/gated Explore 103/436 ms. Idle health previously took 23.6 s. No demonstrated speedup or basis for weakening authentication. TECNO KI5k Android 12 portrait passed touch search, detail, registration and login layout and simulated offline recovery on isolated data. Spoken TalkBack, landscape, camera, uploads, real interruption and device owner/admin flows remain pending. Hosted MFA reached Business review. Operations showed four completions with no horizontal overflow at 390 and 1366 px. Logout restored the login redirect.

## C21 restricted release 6399074

CI 51931747812 passed. Render reported 6399074 live. Anonymous requests received 401. Gated Explore and health returned 200. No catalog digest changed and zero decided submissions retained proof. Playwright confirmed MFA, four completed maintenance events at 390 and 1366 pixels, and logout redirect. Isolated guest search returned 200 with the Explore canonical and no browser challenge. Titles, descriptions, Open Graph image and URLs passed. Warm health, login and Explore samples before and after rollout were 277/258 ms, 4127/3280 ms and 4574/3772 ms respectively. The initial idle health request took 23.7 seconds. Single samples cannot establish a speedup. The daily timer was enabled, but no schedule event appeared by 10:07 UTC for the 09:57 slot. Hosted dispatch 51930820424 passed.

## C21 maintenance and release evidence

PostgreSQL passed 139 tests with 1,255 assertions. SQLite passed 136 with three skips and 1,229 assertions. Pint and isolated level 5 Larastan passed. The isolated vendor test preserved decision history across revision, resubmission, rejection and approval. Only the final decision published one fixture. Notification assertions used fakes. Mailjet independently reported an active staging sender and eight sent messages (two verification, one password, five business). Prior Gmail tests confirmed Spam placement. No claim of inbox placement or hosted approval delivery. Public Docker Chromium passed guest access, draft 404, protected redirects, noindex, canonicals, Open Graph titles, robots and sitemap. No ADB device was connected.

## C21 restricted admin rollout

Hosted Playwright confirmed MFA challenge and successful access to Business Review. Filtered owner accounts, maintenance operations and admin overview returned headings without horizontal overflow at 390 and 1366 pixels. The first script timed out seeking logout on the dashboard. A separate session used the Account form and confirmed /admin redirected to /login after logout. Viewport checks do not establish physical accessibility.

## C21 admin and public access candidate

PostgreSQL passed 138 tests (1,230 assertions) and isolated suspension migration rollback and reapply. SQLite passed 135 with three skips (1,204 assertions). Pint and isolated level 5 static analysis passed. Local fresh Chromium in public Docker mode reached home, Explore and a published detail without credentials. Draft returned 404. Admin and business redirected to login with noindex. Checked canonical metadata, robots and sitemap. Restricted Docker returned 200 health, 401 anonymous root and 200 gated login. Vite and desktop/mobile browser checks with axe passed before final suspension and audit assertions. Hosted acceptance pending.

## C21 restricted rollout and maintenance rehearsal

Render Events confirmed ae54bbc live with matching catalog digests and restricted access. The new maintenance command passed two tests and 18 assertions each on SQLite and PostgreSQL 18. Covered overlap refusal, daily rollover, snapshot deduplication, a rejected local source fixture, retry after disabling that source and no publication. Pint and isolated level 5 analysis passed. No external clock or live source was exercised.

## C21 reviewer acceptance and analysis

Local level 5 Larastan passed with zero findings. PostgreSQL 18 passed 133 tests and 1,156 assertions. SQLite passed 130 with 1,130 assertions and three skips. Pint, Vite and Playwright with axe passed. On staging the owner dashboard and form returned 200 and admin review returned 403 for that owner. A fresh reviewer session required TOTP. Both synthetic submissions had private PNG proof and photo responses with no-store. Revision feedback, prefilled retry and rejection worked. Reviewer IDs persisted and both requests cleared uploads. Neither created a destination. Mailjet reported both notices sent. Inbox receipt of those notices and hosted approval remain unverified.

## C21 hosted account acceptance

Hosted Playwright registered a business owner on 9b0dea2. Both roles persisted. Account lacked a resend button. On 5581915 resend, signed verification, recovery, reset and new password sign-in passed. Gmail received all three messages in Spam. Neon confirmed verification and zero remaining reset tokens. HTTPS health 200, anonymous root 401, authenticated Explore 200. Catalog row digests matched for 127 published, 27 draft and 2 archived. Local PostgreSQL 133 passed (1,147 assertions), SQLite 130 passed (1,123 assertions, three skips). Pint applied. Larastan level 5 fell from 57 to 42.

## C21 staging follow-up after 49f398b

Local Laravel sent synthetic approval, rejection and revision messages via the staging Mailjet account. All three arrived in Gmail Spam. Hosted triggers, verification and recovery links remain pending. Targeted local regression recorded 25 passes, one skip and 318 assertions.

### Earlier status

## C21 authentication follow-up

After the sign-in changes PostgreSQL passed 133 tests and 1,140 assertions. SQLite passed 130 tests and 1,116 assertions with three PostgreSQL skips. Chromium and axe passed the revised owner flow. After normalizing the reset error, the four mail and recovery tests passed on both databases with 60 assertions each. Pint passed. These local results exclude external delivery. Hosted health recovered to 200, anonymous home returned 401 and authorized Explore returned 200 on the prior release.

## C21 recovery

The original Docker gate blocked startup without a password and returned 401 for missing and invalid credentials. A rewrite initially blocked valid requests too. Scoping header removal to the PHP entry point fixed it before deployment. On staging, anonymous requests to pages, proof and build assets returned 401. Authorized requests reached home, search, trips and registration. Business and admin routes redirected to login. The public proof path returned 404 behind the gate. Recovery observed an initial 502 on the health alias followed by a 401 challenge on home.

The newer review notices were tested locally with simulated delivery. PostgreSQL passed 133 tests (1,127 assertions). SQLite passed 130 (1,103 assertions) and skipped three PostgreSQL cases. Chromium with axe, Vite and Pint passed. Static analysis remains open. See [readiness](PRODUCTION_READINESS.md) for operational gaps. None of these results authorizes launch.

## C20 frozen scope

After corrections, PostgreSQL 18 passed 133 tests with 1,124 assertions. SQLite passed 130 with 1,100 assertions and skipped three PostgreSQL cases. Both suites include the empty-module rollback and reapply check. Development destination digests matched C19 for 127 published, 27 draft and two archived rows. Vite, Pint dirty mode, Node syntax and whitespace checks passed. The PHP parser accepted 99 files in app, tests, migrations and routes. PHPStan and Psalm were unavailable. No full static type check was performed.

Chromium registered an owner, used a verified fixture, submitted a business with synthetic proof, checked private access, approved it and opened it through guest search. The administrator requested a revision. The guest saw no pending change. The owner recovered the proposal, corrected it and resubmitted. After approval the guest saw the correction.

HTTP tests separately exercised signed verification with fake notifications, traveler enrollment, multiple listings, competing claims, rejection, transfer, account and listing suspension, stale edits, duplicates, expiry, unauthorized requests and importer protection. Evidence access requires a non-applicant administrator and a pending or disputed submission under 30 days old. Terminal review clears proof. Scheduled deletion still requires a running scheduler.

The first axe run found invalid expanded state on the discovery field, navigation names missing visible text, undersized gallery indicators and two keyboard-inaccessible admin scroll regions. Fixed all four issues. Chromium with axe-core 4.14.1 reported no violations on the sampled pages under WCAG A/AA tags through 2.2. Automated checks do not establish conformance.

The production image used C19 plus the five corrected templates and the committed dependency lock. On the isolated restored database, health, home and Explore returned 200. Anonymous owner, admin and evidence requests redirected. A public proof path returned 404. Five tasks were listed and evidence expiry ran with zero submissions. No hosted tests ran. See [operational gates](PRODUCTION_READINESS.md).

### Physical Android checklist — all pending

Use synthetic data. Record device, browser, Android version, result and reproduction steps.

- Rotate the screen and enlarge text. Check reflow, touch targets, scrolling and keyboard visibility.
- Enable TalkBack. Check focus order, control names, validation errors and status announcements.
- Register, follow verification, add a business and select, cancel and replace a camera photo.
- Upload a synthetic document. Check rotation, fine print and zoom in staff review. Confirm anonymous denial and removal after approval.
- Find the approved business through Explore. Open details, map and trip controls and navigate back.
- Review claims, request changes and approve a resubmission on a narrow screen.
- Interrupt upload and approval on a slow connection. Reconnect, verify status and retry without duplicate records.

## C19 upload regression

The isolated Chromium test failed when a corrupt optional PNG left the empty photo input invalid. After the fix, the owner could omit the photo and submit a synthetic 3024 × 4032 JPEG as required evidence at 360 px. The applicant received 403 from the staff link. The administrator decoded a 1313 × 1750 PNG with a no-store response and received 404 after approval. The full browser script passed. This checks decoding and access control. Physical camera quality and document legibility still need manual review.

## Business owner acceptance at 4d89d6d

| Check | Outcome |
| --- | --- |
| PostgreSQL | 133 passed, 1,124 assertions. Includes rollback, competing keys, claim disputes, account recovery, role checks, approval, photo withdrawal and managed importer protection. |
| SQLite | 130 passed, 1,100 assertions. Three PostgreSQL-only cases skipped. |
| Parallel workers | Two PHP workers against an isolated PostgreSQL 18 cluster submitted matching registrations. One succeeded and one was blocked as a duplicate. Two users claimed the same destination. Both requests entered dispute with zero ownership grants. |
| Backup | Custom-format restore matched the destination digest, 15 migrations, 55 tables, 57 foreign keys and two checks. All 12 listings were synthetic. One fixture had its sample flag cleared to exercise the claim path. |
| Browser | Chromium verified owner registration, unverified redirect, enrollment, proof upload, admin review, publication and revision submission. Owner and staff layouts were checked at 360 and 1440 pixels. Browser verification used a fixture flag. The feature suite tested the actual signed route with fake mail. Public, tourist and earlier admin regression flows passed. |
| Accessibility | Visible field labels, sampled control names, contrast on opaque backgrounds and overflow passed in the tested routes. No physical device, screen reader or full conformance result. |
| Build and static review | Vite and Pint passed. Parsed 116 PHP syntax trees, checked four direct local method references and verified 83 public route actions. This limited static check does not include PHPStan or Psalm. |
| Production image | Docker build, isolated Apache and PostgreSQL startup, migration, taxonomy seed, cache generation, zero sample destinations, business role and expiry task passed. Anonymous requests to owner, review and proof routes redirected. Missing photo and private file probes returned 404. |

The pre-migration and final PostgreSQL digests over all destination columns ordered by ID matched for each real publication group.

| Status | Count | Row digest |
| --- | ---: | --- |
| Published | 127 | `37cc5fad4dbbdc1123432c781a1310f7` |
| Draft | 27 | `6a31e905bb11da806517e7c18c38af57` |
| Archived | 2 | `18ac691d435e41b2e829ecee3e918c43` |

No real owner accounts or claims were required. Local verification does not authorize deployment. See [production blockers](PRODUCTION_READINESS.md).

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
