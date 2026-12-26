# Architecture audit

## Business management audit before implementation at c549c3f

The local role table contained traveler, verifier and admin. Guest access is anonymous. User already implements MustVerifyEmail. AuthController handles signed verification, recovery, registration and account deletion. Registration assigns traveler through role_user. EnsureAdminRole admits both administrators and verifiers, so it cannot alone authorize access to ownership evidence. No vendor or owner role, establishment model, claim records or ownership links were found in application code, routes, migrations or PostgreSQL.

Destinations remain the sole catalog. Use existing categories, prices, hours, amenities, verification and publication records. Reuse visitor event counts without exposing user or session identifiers. AdminController publishes draft destinations, CatalogEditorController edits drafts, source collection proposes changes and the campaign importer writes directly. Keep new submissions outside destinations until approval, lock existing rows on review and block imports from changing owner-managed data. Keep existing account recovery and add business participation without replacing traveler access.

One current management relationship per destination prevents simultaneous owners. Keep claim, decision and proposed change history separate from the current assignment. A competing claim needs manual resolution. Only an administrator other than the applicant may approve. Preserve private evidence outside public media and exported catalog data. Explicit account deletion must remove proof and revoke access without deleting verified listings.

Before migration the 156 real destinations comprised 127 published, 27 drafts and two archived. A PostgreSQL EXPLAIN ANALYZE search for Davao among public names returned 15 rows in 0.483 ms with nine shared buffer hits. A sequential scan at this size does not justify a new text index. Use indexes on owner, review state and destination for the new workflows.

## Local inventory, 2026-12-26

Retain the Laravel modular monolith. Discovery, editorial review and trips share destination IDs and need consistent publication state. Separate deployments would add synchronization and operating costs without an observed bottleneck.

Artisan listed 73 application routes excluding vendor routes, including 26 under admin. The admin group uses authentication and EnsureAdminRole. The repository has eight controllers, 15 models under domain Models directories and one under app/Models. No separate Request or Policy classes were found. Check controller validation, ownership queries and middleware together when changing access.

The tree contains 38 Blade views, 11 config files, 13 migrations, 19 PHP test classes by filename and one CI workflow. Three command files supplement console routes. The scheduler collects weekly and runs stale checks, analytics pruning and resource snapshots daily. No app/Jobs classes were found. Listing the schedule does not prove a worker runs it.

## Request and data paths

- Discovery reads published destinations from PostgreSQL. Recommendation evaluates preferences against catalog attributes. Blade renders Explore before any optional Leaflet request. Map failure leaves the list available.
- Administration collects configured feeds and records observations. New candidates stay in review. Existing changes require a pending proposal and matching original value. The campaign importer has a separate reviewed publication path. Keep evidence-only sources out of scheduled fetches.
- TripPlanning stores guest drafts in browser storage. A signed-in traveler chooses which draft to import. The server resolves available stops against the catalog and snapshots costs. Shared provides cross-domain services including URL checks.

## Findings and changes

| Severity | Finding | Action |
| --- | --- | --- |
| High | Account sign-in uploaded local drafts automatically | Require a per-draft action and server confirmation. Preserve unrelated drafts. |
| High | A second decision or stale proposal could overwrite reviewed data | Lock the proposal and destination during approval. Check field, value and current content. A single edit no longer refreshes whole-listing verification. |
| High | Ambiguous locations could enter the wrong city | Share ResearchCity between collection and import. Reject unresolved locations for new records. |
| Medium | Guest estimates used incorrect price attributes | Read PHP amounts and units, show ranges and distinguish missing costs. |
| Medium | Per-row destination reads in proposal review and guest import | Fetch by ID or slug in batches. |
| Medium | Missing map assets left users without an explanation | Localize retry and missing-coordinate states. |
| High | Provisioning could replace credentials and silently skip email verification or role assignment | Create new users only, set the timestamp explicitly and assign the seeded role in the same transaction. |
| High | Production reviewers could access tools without enrolling a second factor | Require enrollment in production and prevent disabling MFA there. |
| Medium | Selecting a category discarded literal name searches | Limit candidates by name before ranking, including results requiring confirmation. |
| Medium | Reloading a detail page displayed saved places as unsaved | Read the signed-in user's bookmark before rendering the toggle. |

## PostgreSQL and remaining work

The public schema in lakbaylink_dev had 53 tables, 107 indexes and 52 foreign keys. For 35 foreign keys, no nonpartial index began with the first child column. This screen alone does not justify adding 35 indexes. An EXPLAIN ANALYZE lookup of source_observations by destination_id scanned 257 rows, returned one and took 0.122 ms on this machine. Recheck with larger batches and realistic queue filters.

Keep observations separate from current values and itinerary cost snapshots separate from changing catalog prices. Review [relationships](DATABASE_ERD.md), unique constraints and update anomalies before any normalization migration. The [database review](DATABASE_ERD.md) records the key dependencies and limits checked in C16.

The importer (970 lines) and trip controller (577 lines) remain the largest PHP files in app at this pass. Further extraction needs characterization tests for evidence precedence and budget semantics. A scan of explicit cross-domain PHP imports found no cycle. Discovery imports Recommendation and Destinations. Recommendation and TripPlanning import Destinations. Administration imports Destinations and Shared. Destinations imports Shared. This excludes runtime resolution and fully qualified calls. Package usage, full authorization coverage, frontend duplication and production scheduling remain open. No package changes, migration edits or tracked file removals in this pass. A stale ignored public/hot marker moved to storage/app/vite-stale-hot so local pages use the Vite build.
