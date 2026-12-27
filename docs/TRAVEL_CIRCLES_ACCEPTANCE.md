# Travel Circles v1.1 acceptance

27 December 2026 · Feature branch · **Production activation blocked**

## Design and privacy

Verified accounts can create a private circle or accept a single-use invitation addressed to their existing account. The owner supplies the registered email. A recipient can use the in-app invitation or a link with a 256-bit random code in the fragment. Only its SHA-256 digest is stored. The link is optional and is not a bearer credential. Issuing a replacement invalidates the prior code. Transfer revokes pending invitations. An account must exist before invitation. Registration and verification continue to use the existing account flow.

The owner is recorded once on `circles`. Each user has one membership per circle. Acceptance locks the recipient and circle before checking capacity. The defaults are 20 members, 10 circles per account, 24 hours for invitations and a maximum 24-hour sharing session. Circle actions use the authenticated verified web routes under `/circles`. Notifications use the existing inbox and contain event text only. No GPS events are sent to the inbox or Firebase.

Each sharing session occupies one `circle_locations` row keyed by membership. The consent screen sends the largest displayed membership ID. Starting locks the circle, checks that value against the current maximum and records it as the audience boundary. This depends on monotonically assigned membership IDs. Do not resequence or reuse them. A join or rejoin gets a higher ID and cannot read an earlier session. Extending a session preserves its audience and precision. Restarting replaces the session and its write credential.

Reads require matching membership, an eligible account, no block in either direction, an eligible audience and unexpired consent. Global roles grant no exception. Only the owner of a position can update it. A row lock, hashed write credential and strictly increasing sample time reject stale or replaced writes. Stop deletes the row. Membership deletion cascades to location deletion. Deleting an owner closes their circles. Transfer first to keep them.

Approximate mode rounds both axes to 0.01° on the device before sending, about 1.1 km grid spacing around Davao. The server repeats rounding and reports at least 800 m uncertainty. This reduces precision but cannot conceal patterns of movement or guarantee anonymity. Precise mode transmits the GPS fix and accuracy. Only current coordinates are stored, in numeric columns with range checks. They are readable to privileged database operators. Query exceptions on writes return a generic failure to avoid logging SQL bindings. Browser responses are private and no-store. The notification worker has no fetch handler. No coordinates are persisted by the client. Recipients can still copy information while authorized.

The page watches GPS in the foreground. Moving, significant and stationary update thresholds are 12, 5 and 40 seconds respectively, with a 45-second stationary check. A visible viewer normally polls every 12 seconds for all their circles, about five requests per minute. Errors back off to 60 seconds. A hidden page clears rendered points and suspends transmission. Closing the page stops updates. Reloading requires renewed consent to transmit. The last position may remain visible for up to five minutes within the session. At 30 seconds the point is delayed, after two minutes outdated, and after five minutes coordinates are withheld. Revocation takes effect on the server immediately and disappears on the viewer's next successful poll or loss of connectivity.

Leaflet uses the existing map and local road graph. A route represents the last authorized position at calculation time. Recalculate manually after movement. The map drops a revoked destination and its route. Member directions never link out to Google. Map tiles still disclose the viewed area to OpenStreetMap. Approximate points, off-road positions and locations beyond the road graph can be unroutable.

Review the [Philippine Data Privacy Act, sections 11–13, 16 and 20](https://privacy.gov.ph/data-privacy-act/) with the data protection officer before activation. Identifiable positions require a stated purpose, appropriate consent, limited retention, access controls and a withdrawal path. The implementation uses voluntary per-circle sharing. No guardian tracking or new age verification is included. No explicit minimum age was found in the registration view or public terms inspected. Confirm the applicable age policy, rights contact, processor arrangements and backup retention. This is an engineering review, not legal sign-off.

## Verification

| Requirement | Status | Evidence |
| --- | --- | --- |
| Circle management, permissions, invitation lifecycle | Pass | Feature tests cover limits, replay, wrong account, transfer, removal, leave, closure and expiry. Browser acceptance uses an existing registered account. |
| Joining before registration | Partial | A verified recipient can join from the inbox after sign-in. An unregistered contact must register before the owner issues an invitation. |
| Consent, updates, freshness and privacy | Pass | Tests cover coarse transmission, precise mode, consent validation, late arrivals, rejoining, blocks, admin isolation, invalid samples, expiry, replacement, logout, stop-all and independent throttles. |
| Map and directions | Pass | Chromium tested synthetic movement, member selection, driving, walking, refresh, offline clearing, recovery and removal of the route and marker. |
| Responsive UI and notifications | Partial | Chromium exercised 360, 390 and 1280 px contexts. Overflow assertion at 390 px. Inbox integrated. No full screen-reader or device-specific notification acceptance. |
| Storage and concurrency | Pass | Local PostgreSQL test database, 9 tests and 463 assertions. Separate PHP processes raced invitation acceptance, GPS submissions and stop. Migration down/up passed with user retention. |
| Local performance | Partial | Bounded sequential runs below, plus concurrent writes. No sustained multi-circle production load or battery measurement. |
| Regression | Pass | SQLite suite, 164 passed and 4 skipped out of 168, 1,882 assertions. The PostgreSQL-only concurrency test passed separately. Vite build and Pint passed. |
| Physical Android | Blocked | No phone available. Emulation does not establish actual GPS, permission, lock-screen or battery behavior. |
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

## Release and rollback

- Keep `TRAVEL_CIRCLES` off in production. It defaults on only in local and testing environments. Rebuild the route and configuration caches whenever changing it.
- Apply the additive migration before enabling routes. Verify database permissions, HTTPS, debugging off, request-body redaction, private responses, quotas and real backup retention. Physical deletion from historical backups is unverified.
- `php artisan lakbay:expire-circles` deletes expired positions and invitations and drops notices older than 30 days. Laravel schedules it every minute. Opening the overview also purges expired positions. The existing external daily maintenance workflow does not run this minute schedule. Confirm an approved cleanup runner and verify deletion during idle periods before activation. Expiration is always enforced independently on reads.
- To withdraw the feature, disable routes, drain in-flight requests and purge active positions using an approved production procedure before any reactivation. Restore the prior app revision while retaining the additive schema. Rolling back the migration destroys circle data and needs separate authorization.
- Reproduce with `php artisan test --compact --no-interaction` using the guarded in-memory SQLite configuration. For PostgreSQL use the isolated local `lakbaylink_test` database only, with testing environment and no database URL. Run both circle test files. Set `CIRCLE_METRICS=1` for query-plan output from PHPUnit. Build assets and run `node tests/playwright/verify-circles.mjs` for browser checks.
