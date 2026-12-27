# Travel Circles v1.1 acceptance

27 December 2026 · Predeployment evidence. See the progress checkpoint for live rollout results.

## Design and privacy

Verified accounts can create a private circle or accept a single-use invitation addressed to their existing account. The owner supplies the registered email. A recipient can use the in-app invitation or a link with a 256-bit random code in the fragment. Only its SHA-256 digest is stored. The link is optional and is not a bearer credential. Issuing a replacement invalidates the prior code. Transfer revokes pending invitations. An account must exist before invitation. Registration and verification continue to use the existing account flow.

The owner is recorded once on `circles`. Each user has one membership per circle. Acceptance locks the recipient and circle before checking capacity. The defaults are 20 members, 10 circles per account, 24 hours for invitations and a maximum 24-hour sharing session. Circle actions use the authenticated verified web routes under `/circles`. Notifications use the existing inbox and contain event text only. No GPS events are sent to the inbox or Firebase.

Each sharing session occupies one `circle_locations` row keyed by membership. The consent screen sends the largest displayed membership ID. Starting locks the circle, checks that value against the current maximum and records it as the audience boundary. This depends on monotonically assigned membership IDs. Do not resequence or reuse them. A join or rejoin gets a higher ID and cannot read an earlier session. Extending a session preserves its audience and precision. Restarting replaces the session and its write credential.

Reads require matching membership, an eligible account, no block in either direction, an eligible audience and unexpired consent. Global roles grant no exception. Only the owner of a position can update it. A row lock, hashed write credential and strictly increasing sample time reject stale or replaced writes. Stop deletes the row. Membership deletion cascades to location deletion. Deleting an owner closes their circles. Transfer first to keep them.

Approximate mode rounds both axes to 0.01° on the device before sending, about 1.1 km grid spacing around Davao. The server repeats rounding and reports at least 800 m uncertainty. This reduces precision but cannot conceal patterns of movement or guarantee anonymity. Precise mode transmits the GPS fix and accuracy. Only current coordinates are stored, in numeric columns with range checks. They are readable to privileged database operators. Query exceptions on writes return a generic failure to avoid logging SQL bindings. Browser responses are private and no-store. The notification worker has no fetch handler. No coordinates are persisted by the client. Recipients can still copy information while authorized.

The page watches GPS in the foreground. Moving, significant and stationary update thresholds are 12, 5 and 40 seconds respectively, with a 45-second stationary check. A visible viewer normally polls every 12 seconds for all their circles, about five requests per minute. Errors back off to 60 seconds. A hidden page clears rendered points and suspends transmission. Closing the page stops updates. Reloading requires renewed consent to transmit. The last position may remain visible for up to five minutes within the session. At 30 seconds the point is delayed, after two minutes outdated, and after five minutes coordinates are withheld. Revocation takes effect on the server immediately and disappears on the viewer's next successful poll or loss of connectivity.

Leaflet uses the existing map and local road graph. A route represents the last authorized position at calculation time. Recalculate manually after movement. The map drops a revoked destination and its route. Member directions never link out to Google. Map tiles still disclose the viewed area to OpenStreetMap. Approximate points, off-road positions and locations beyond the road graph can be unroutable.

Review the [Philippine Data Privacy Act, sections 11–13, 16 and 20](https://privacy.gov.ph/data-privacy-act/) with the data protection officer before activation. Identifiable positions require a stated purpose, appropriate consent, limited retention, access controls and a withdrawal path. The implementation uses voluntary per-circle sharing. Starting or extending requires a fresh 18+ self-declaration on both client and server. The owner chose adulthood as the eligibility threshold for sending locations, consistent with the [age of majority](https://www.lawphil.net/statutes/repacts/ra1989/ra_6809_1989.html). This is a product rule, not a universal digital consent threshold. No date of birth is collected. Self-declaration cannot independently establish age. Ordinary travel features remain available. No explicit minimum age was found in the registration view or public terms inspected. The [National Privacy Commission child transparency guidance](https://privacy.gov.ph/wp-content/uploads/2024/12/Advisory-2024.12.17-Guidelines-on-Child-Oriented-Transparency-w-SGD.pdf) calls for age-appropriate explanation and risk assessment. The notice adds a trusted-adult prompt. No new age cutoff, birth date collection or parental tracking was introduced. Recipients can retain independent copies. Consent and policy notices explain this risk. No guardian tracking is supported. This is an engineering review only.

### Child safety review

A young person can join a circle, reveal their name or be pressured to disclose a home or school location. An approximate grid can still identify a small community. A member can copy another person's position. Joining never starts GPS. Restrict sending and extending to self-declared adults, explain the audience before sharing, default to approximate, and keep blocking and withdrawal available. A checkbox cannot detect a false declaration or coercion. Avoid collecting birth dates or identity documents for this control. Reassess before expanding the audience or enabling background tracking. The owner chose this policy. Formal legal review remains separate.

### Recovery history

On 27 December 2026 the Neon console showed the production branch on Free, Singapore, one branch, a six-hour history window, no snapshots and no snapshot schedule. No settings were changed. The [Free plan](https://neon.com/docs/introduction/plans) caps history at 1 GB of changes, so recoverability can end earlier. This is a project recovery window, not a guaranteed physical erasure deadline. Deleting a live row does not selectively purge historical versions. No independent export inventory or provider media purge was verified. Before serving a restored database, keep sharing disabled, remove restored positions under an approved recovery procedure, and check that withdrawn memberships and blocks are respected.

## Verification

| Requirement | Status | Evidence |
| --- | --- | --- |
| Circle management, permissions, invitation lifecycle | Pass | Feature tests cover limits, replay, wrong account, transfer, removal, leave, closure and expiry. Browser acceptance uses an existing registered account. |
| Joining before registration | Partial | A verified recipient can join from the inbox after sign-in. An unregistered contact must register before the owner issues an invitation. |
| Consent, updates, freshness and privacy | Pass | Tests cover coarse transmission, precise mode, consent validation, late arrivals, rejoining, blocks, admin isolation, invalid samples, expiry, replacement, logout, stop-all and independent throttles. |
| Map and directions | Pass | Chromium tested synthetic movement, member selection, driving, walking, refresh, offline clearing, recovery and removal of the route and marker. |
| Responsive UI and notifications | Partial | Chromium exercised 360, 390 and 1280 px contexts. Overflow assertion at 390 px. Inbox integrated. No full screen-reader or device-specific notification acceptance. |
| Storage and concurrency | Pass | Local PostgreSQL test database, 10 tests and 479 assertions. Separate PHP processes raced invitation acceptance, GPS submissions and stop. Migration down/up passed with user retention. |
| Local performance | Partial | Bounded sequential runs below, plus concurrent writes. No sustained multi-circle production load or battery measurement. |
| Regression | Pass | SQLite suite, 165 passed and 4 skipped out of 169, 1,898 assertions. The PostgreSQL-only concurrency test passed separately. Vite build and Pint passed. |
| Physical Android | Partial | Android 12, Chrome 159 over USB localhost. Core phone workflows passed with limitations below. |
| Release checks | Partial | Composer and npm audits reported no advisories. Confirm CI on the exact branch revision and production retention controls before release. |
| Deployment | Blocked | No production migration, activation or Render revision for v1.1. |
| Production QA cleanup | Not Applicable | No production QA accounts or locations were created. Browser tests use disposable local SQLite files. |

### Local measurements

Mean request times in milliseconds from the in-process PostgreSQL feature test, one update and one read per participant per group. These exclude internet transit and hosted cold starts.

| Members | Update | Read |
| ---: | ---: | ---: |
| 2 | 3.61 | 6.25 |
| 5 | 4.09 | 4.52 |
| 10 | 3.43 | 3.84 |
| 20 | 3.50 | 4.35 |

The test asserted one location query per read and one current row per sharing member. At 20 members, EXPLAIN ANALYZE used the unique viewer membership index and location primary key, with a small users table scan. Execution took 0.197 ms. Chromium reported 9.8 MiB of used JS heap at the end of one run. This is a snapshot, not a memory trend.

## Physical Android evidence · 27 December 2026

The physical device created and joined separate circles. The user reported denying the first origin. The app observed a timeout and neither viewer received a location. Chrome granted one-time permission on localhost. A real device fix reached only the intended desktop account. New samples improved reported accuracy from about 12 to 5 metres. Approximate mode sent grid-rounded positions. Restarting the page paused updates. The second session expired after 15 minutes on both accounts without a manual stop.

Walking, driving, recalculation, touch pan, in-tab offline simulation, recovery, stop, block, unblock and removal passed. The simplified map displayed two labels, distance and a full-width stop control at 360 px. Android showed pending and successful invitation feedback. Simulated stop failure showed a warning and retry succeeded. The user rotated and locked/unlocked the device. Only portrait and the restored session were independently observed. A 720 × 360 DevTools override fit without horizontal overflow. USB power was connected, battery 49–50%, temperature 36.5 to 35.2 °C. No unplugged drain estimate. Standalone PWA, full browser process restart, same-origin denial recovery and TalkBack remain unverified. No personal coordinates recorded in this report.

### Button and permission follow-up

At 360 × 666 CSS pixels the expanded Android controls had a minimum measured 12 px gap. With the keyboard visible the 347 px visual viewport contained both the 44 px email field and its 44 px invitation button. The checkbox has a 44 px label. Desktop browser checks also covered widths 320, 360, 390, 720 and 1200 without horizontal overflow. The phone had auto-rotation disabled. Landscape remains simulated. Lock and tab changes were user-reported, with no captured hidden event to establish background behavior.

On the same localhost origin, Android returned denied with an empty location list, then granted. A subsequent approximate session appeared in the single-member QA circle. Stop returned confirmation and the server list was empty. The browser regression covers denial, retry, a failed stop with no success message, a disabled pending stop and confirmed revocation.

### Repeatable device protocol

Use an authorized device and two dedicated verified QA accounts on an isolated HTTPS instance of the candidate build. Record device, Android and Chrome versions, build SHA, permission mode, timestamps and outcomes. Keep real coordinates, links and tokens out of reports. Use a safe public location and a stationary tester for driving previews.

1. Start with no sharing. Deny the location prompt. Confirm the viewer sees no marker and the database has no session. Restore permission in Android and Chrome, return to the PWA and confirm nothing starts until explicit consent.
2. Start a 15-minute precise session. Walk to a second public point with the screen on. Check accuracy, freshness and viewer updates. Restart in approximate mode and verify rounding before transmission. Revoke permission during sharing and confirm updates cease. Restore access and require fresh confirmation.
3. Preview walking and driving from GPS and a manually chosen start. Move the sharing phone. Confirm the old route is labeled, refresh explicitly, then stop sharing. Verify marker and route removal on the viewer's next poll.
4. Start another 15-minute session, note server expiry and close both clients. Confirm access denial at expiry without opening the overview. Check row counts directly before and after the independent cleanup run. Require deletion of the expired row and preservation of a longer-lived control. Record job ID and actual delay.
5. Minimize, lock, disconnect, reconnect and close the installed PWA in separate trials. Check that stale positions disappear after five minutes without a fix. Confirm no queued replay or silent restart after closure, logout or expiry. Do not assume background GPS.
6. Compare battery percentage, visible GPS indicator and update counts for equal 30-minute intervals with sharing off, on and screen locked. Match brightness, network and battery-saver settings. Record heat or abnormal drain and verify no further updates after stop. Report measurements without inventing a pass threshold. Restore permissions and remove only the test fixtures.

## Hosted cleanup

The first GitHub slot at 04:13 UTC was still missing after 90 minutes. [Manual run 52060227612](https://github.com/JhonnCris/LakbayLink/actions/runs/52060227612) removed one expired fixture in each table and preserved all active controls. Re-armed at 05:03 UTC. Disabled the GitHub gate before testing Cloudflare.

The owner confirmed Workers Free. The [scheduled Worker](../scripts/circle-expiry.mjs) has no web handler, public subdomain or preview URL. Its dedicated secret authenticates only for DELETE on three filtered views. The batch never follows redirects, retries transient failures twice and logs no coordinates or database payloads. The initial Cloudflare run failed before the request completed. After switching to manual redirect handling, the unattended 06:30 UTC trigger succeeded with zero errors and roughly 1.1 ms CPU. At 06:30:58 UTC each of three tables had one active control left and zero expired rows. The temporary diagnostic schedule was removed. Permanent schedule is 07 and 37 minutes past each hour UTC.

The [backup workflow](../.github/workflows/circle-cleanup.yml) is gated on main and LAKBAY_CIRCLE_CLEANUP=enabled. Its login sees only deletions overdue by 90 minutes through the same views. Every four hours it catches up and fails the check if it recovered any rows. Check Actions failures and Cloudflare invocation history, quota and secret validity, then dispatch manually if needed. A delayed or dropped GitHub run can delay detection. No guaranteed deletion deadline. Expired rows must remain inaccessible immediately.

[Workers Free](https://developers.cloudflare.com/workers/platform/limits/) allows 100,000 daily requests and 10 ms CPU per trigger. At 0.25 CU and five minutes per isolated wake, 48 primary and six backup wakes per day use about 35 CU-hours per 31 days before traffic and retries, within the Neon Free 100 CU-hour allowance. Monitor actual usage. Public GitHub standard runners incur no mandatory fee.

The isolated SQLite and PostgreSQL test `test_cleanup_deletes_only_expired_positions_without_viewer_traffic` created 15- and 30-minute sessions and advanced the application clock without HTTP requests. The table held two rows at minute 16 before the command, one after cleanup, the same active row after retry, then zero after minute 31. Both memberships survived. YAML and Bash syntax passed. Neon reported 2.73 CU-hours since December 25 and a 0.25–2 CU compute range. The Free budget supports the projected idle schedule at minimum compute. Monitor real usage as traffic grows.

The hosted runner performs three atomic DELETE statements on owner-defined security-barrier views limited to expired locations, expired invitations and notices older than 30 days UTC. No direct table grants. Under the actual maintenance login the isolated test returned false for table reads, direct deletes and view reads. Each filtered delete affected one expired fixture, then zero on retry. The verification transaction rolled back before unattended execution. If no successful scheduled run occurs for 90 minutes, check Actions history, quota, secrets and role permissions, then dispatch a catch-up run and verify the backlog. Check for inactivity suspension before 60 days.

## Release and rollback

- Keep `TRAVEL_CIRCLES` off until preactivation checks pass. It defaults on only in local and testing environments. Rebuild the route and configuration caches whenever changing it.
- Apply the additive migration before enabling routes. Verify database permissions, HTTPS, debugging off, request-body redaction, private responses, quotas and the recovery controls above.
- `php artisan lakbay:expire-circles` deletes expired positions and invitations and drops notices older than 30 days. Laravel schedules it every minute. Opening the overview also purges expired positions. The existing external daily maintenance workflow does not run this minute schedule. Cloudflare handles unattended expiry independently. Expiration is always enforced independently on reads.
- To withdraw the feature, disable routes, drain in-flight requests and purge active positions using an approved production procedure before any reactivation. Restore the prior app revision while retaining the additive schema. Rolling back the migration destroys circle data and needs separate authorization.
- Reproduce with `php artisan test --compact --no-interaction` using the guarded in-memory SQLite configuration. For PostgreSQL use the isolated local `lakbaylink_test` database only, with testing environment and no database URL. Run both circle test files. Set `CIRCLE_METRICS=1` for query-plan output from PHPUnit. Build assets and run `node tests/playwright/verify-circles.mjs` for browser checks.
