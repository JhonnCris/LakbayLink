# LakbayLink — Database Architecture & ERD

## C21 maintenance and release evidence

The isolated staging runner uses lakbay_scheduler.cache and cache_locks with the Laravel cache schema. Neither contains application sessions. Neon measured 12 MB. Read-only EXPLAIN ANALYZE measured 0.179 ms for a 20-row Davao search, 0.067 ms for eight operation events, 0.120 ms for two account session counts and 0.032 ms for an empty review queue. These small samples do not justify new indexes or establish throughput.

## C21 admin and public access candidate

users.suspended_at is nullable. Suspension, reactivation and session revocation lock the user, invalidate remembered access, remove database sessions and record an audit entry in one transaction. Existing role_user, sessions and audit_logs support account and operations views. Mailjet acceptance does not prove inbox delivery.

## C21 staging and load checks

Dedicated Neon PostgreSQL 18.7, TLS 1.3 with verify-full, 15 forward migrations and 57 validated foreign keys. The initial transfer used a read-only development snapshot, a target transaction and per-table comparisons. All 156 real destinations retained IDs and status digests. No development users or sample destinations were copied. The existing Neon project was untouched.

Local PostgreSQL 18 EXPLAIN ANALYZE used temporary tables with 3,120 listing variants, 3,120 assignments, 20,000 requests and 2,000 jobs. Single probes took 4.725 ms for name search, 0.777 ms for city/category filtering, 0.386 ms for an owner page, 0.090 ms for pending requests, 0.198 ms for locking matching claims, 0.061 ms for recent jobs and 16.226 ms for decoding two 900 KB synthetic payloads. Rolled back. These timings exclude network, encryption and HTTP overhead. No schema change justified.

## C20 database review

PostgreSQL 18 confirmed seven business indexes including the destination ownership primary key and unique pending key. One destination determines the current assignment. A request ID determines an independent proposal snapshot and decision. Multiple requests per account and destination are intentional. No new normalization issue warranted a migration.

The pending queue ID probe used a backward index-only scan on business_requests_status_id_index (1.097 ms execution, zero rows). This measures the empty queue only. Submission and decision transactions lock the relevant records, compare listing versions and guard duplicate pending keys. The two-connection test checks lock contention for registrations and claims. The importer checks assignment history before writes. An isolated production-mode schema dump restored all 15 migrations into a separate database with zero requests. This did not exercise restoration of private documents.

## Business module relationships

```text
users 1 ---- * role_user * ---- 1 roles
users 1 ---- * business_requests * ---- 0..1 destinations
users 1 ---- * business_ownerships 0..1 ---- 1 destinations
users 0..1 ---- * business_requests (reviewer_id)
```

The [migration](../database/migrations/2026_12_26_043540_add_business_management.php) adds two relations, five foreign keys, business contact and suspension fields on users, the role, the tourism services category and an engagement index. The account ID determines private contact and access state. Destination ID determines the single current assignment, its revision and status. Revocation keeps the row and clears the user reference. A request ID determines the proposed snapshot, decision, feedback, reviewer and optional evidence. The nullable pending key excludes simultaneous requests for the same owner and listing, a second open revision or a duplicate new name within a city. Separate people may submit competing claims.

This is a practical BCNF review of determinants in the new relations. A historical proposal can repeat a formerly public value. It describes a decision at a point in time and does not define a second current catalog. Images and evidence share the lifecycle of their request. The queue projects metadata, excluding the large image values. No trigger or stored function is required.

The seven indexes on the two new tables cover primary keys, pending uniqueness, status and ID for review, user and ID for history, destination and status for claims and photos, and user and status for managed listings. The analytics index covers destination, event type and time. EXPLAIN ANALYZE selected the status index for an empty review queue (0.054 ms). A 12-listing probe with a correlated subquery scanned analytics 12 times. The dashboard now groups all visible IDs in one query. A grouped probe scanned events once (0.099 ms, no matching events). Public name search returned 15 rows in 0.185 ms. These measurements describe a small development database. Recheck under real load.

Rollback was tested on SQLite and PostgreSQL with a populated catalog and no owner records. The reverse migration refuses to discard submissions, ownerships, assigned owner roles or primary tourism service listings. Once business data exists, preserve it and use a compatible forward correction.

## PostgreSQL 18 verification, 2026-12-26

The diagram below is conceptual. The migrations and PostgreSQL catalog describe the installed schema.

- Destination slugs identify listings. Names can repeat across branches. Assignment tables use destination and attribute IDs as composite keys. The primary category also appears in the assignments for filtering. This redundancy requires coordinated writes. The local check found no missing primary assignments.
- Operating hours use one row per destination and weekday. The key cannot represent split service intervals. Preserve split schedules in evidence until multiple intervals are supported.
- Itinerary day numbers are unique within a trip. Activity prices are snapshots and can differ from current rates. Audit changes and extracted evidence use PostgreSQL `json` columns. The earlier proposed raw token column was absent.
- The [range migration](../database/migrations/2026_12_26_041249_enforce_catalog_coordinate_and_price_ranges.php) requires both coordinates or neither, latitude within ±90 and longitude within ±180. Prices use nonnegative PHP amounts with an optional upper bound at least as large as the lower bound. SQLite relies on intake validation. Geographic scope and branch identity still require separate checks.
- Duplicate candidate pairs have an ordered unique key. It cannot rule out reversed pairs. No reversed or self pairs were found locally. No partial unique index was found. These checks cover selected functional dependencies and do not establish BCNF for every relation.

---

## 2. Entity-Relationship Diagram

```mermaid
erDiagram
    COUNTRIES ||--o{ REGIONS : contains
    REGIONS ||--o{ CITIES : contains
    CITIES ||--o{ DESTINATIONS : hosts
    DESTINATION_CATEGORIES ||--o{ DESTINATIONS : primary_category
    DESTINATIONS ||--o{ DESTINATION_CATEGORY_ASSIGNMENTS : has
    DESTINATION_CATEGORIES ||--o{ DESTINATION_CATEGORY_ASSIGNMENTS : classifies

    DESTINATIONS ||--o{ DESTINATION_PRICES : has
    PRICE_UNITS ||--o{ DESTINATION_PRICES : measured_in
    DESTINATIONS ||--o{ OPERATING_HOURS : schedules
    DESTINATIONS ||--o{ DESTINATION_AMENITIES : offers
    AMENITIES ||--o{ DESTINATION_AMENITIES : defines
    DESTINATIONS ||--o{ DESTINATION_CUISINES : serves
    CUISINES ||--o{ DESTINATION_CUISINES : defines
    DESTINATIONS ||--o{ DESTINATION_ATMOSPHERES : has_vibe
    ATMOSPHERE_ATTRIBUTES ||--o{ DESTINATION_ATMOSPHERES : defines

    DESTINATIONS ||--o{ DESTINATION_MEDIA : showcases
    MEDIA_LICENSES ||--o{ DESTINATION_MEDIA : governs

    INFORMATION_SOURCES ||--o{ SOURCE_OBSERVATIONS : produces
    DESTINATIONS ||--o{ SOURCE_OBSERVATIONS : informs
    DESTINATIONS ||--o{ VERIFICATION_RECORDS : undergoes
    USERS ||--o{ VERIFICATION_RECORDS : reviews
    DESTINATIONS ||--o{ PUBLICATION_RECORDS : tracks

    USERS ||--o{ USER_ROLES : assigned
    ROLES ||--o{ USER_ROLES : grants
    USERS ||--o{ SAVED_DESTINATIONS : saves
    DESTINATIONS ||--o{ SAVED_DESTINATIONS : saved_by
    USERS ||--o{ USER_COLLECTIONS : owns
    USER_COLLECTIONS ||--o{ COLLECTION_ITEMS : contains
    DESTINATIONS ||--o{ COLLECTION_ITEMS : listed_in

    USERS ||--o{ ITINERARIES : plans
    ITINERARIES ||--o{ ITINERARY_DAYS : structured_into
    ITINERARY_DAYS ||--o{ ITINERARY_ACTIVITIES : schedules
    DESTINATIONS ||--o{ ITINERARY_ACTIVITIES : visited_at

    USERS ||--o{ AUDIT_LOGS : triggers
    DESTINATIONS ||--o{ CORRECTION_REQUESTS : receives
```

---

## 3. Core Entity Groups & Key Constraints

1. **Geography (`countries`, `regions`, `cities`):** Hierarchical location model supporting Davao City, Samal Island (IGACOS), and Davao Region initially, extensible nationwide/internationally.
2. **Destinations & Taxonomy (`destinations`, `destination_categories`, `amenities`, `cuisines`, `atmosphere_attributes`):**
   - `destinations` holds `official_name`, `slug` (unique), `city_id`, `latitude`, `longitude`, `publication_status` (`draft | pending_review | published | archived`), `verification_status` (`unverified | verified | stale | disputed`), `last_verified_at`.
   - Join tables (`destination_amenities`, `destination_cuisines`, `destination_atmospheres`) include `confirmation_status` (`confirmed_yes | confirmed_no | unknown`) so **unknown is never conflated with confirmed negative**.
3. **Pricing & Hours (`destination_prices`, `price_units`, `operating_hours`):**
   - `price_units` normalizes units (`per_person`, `per_night`, `entrance_fee`, `per_cottage`, `per_activity`).
   - `destination_prices` stores `amount_min_php`, `amount_max_php`, `is_estimated`, `last_verified_at`, and `CHECK (amount_min_php >= 0 AND (amount_max_php IS NULL OR amount_max_php >= amount_min_php))`.
4. **Provenance & Verification (`information_sources`, `source_observations`, `verification_records`, `publication_records`, `correction_requests`):**
   - Every material attribute or observation links to a source URL, source type, retrieval timestamp, and reviewing admin.
5. **Trip Planning (`saved_destinations`, `user_collections`, `collection_items`, `itineraries`, `itinerary_days`, `itinerary_activities`):**
   - `itineraries` defaults `visibility = 'private'` with explicit `share_token` only when shared.
   - `itinerary_activities` enforces `(itinerary_day_id, sort_order)` uniqueness/ordering within transactions.

---

## 4. Migration Plan (Batch 1+)
1. Geographic hierarchy & taxonomy lookup tables.
2. Users, roles, permissions, MFA & audit logs.
3. Destinations, pricing, operating hours, amenities, cuisines, atmospheres, media & licenses.
4. Provenance, source observations, verification & publication records, correction requests.
5. Saved destinations, collections, itineraries, days, and activities.
