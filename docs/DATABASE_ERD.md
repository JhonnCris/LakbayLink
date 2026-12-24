# LakbayLink — Database Architecture & ERD

> **Status:** Batch 0 (Initial Conceptual & Logical Schema)
> **Target RDBMS:** PostgreSQL 18 (BCNF-aligned)

---

## 1. Normalization & Design Principles

- **Target:** Boyce-Codd Normal Form (BCNF) across core relational entities.
- **Documented Exceptions:**
  - `audit_logs.changes` (`JSONB`): Immutable event payload storing before/after diffs for arbitrary audited models.
  - `source_observations.extracted_payload` (`JSONB`): Heterogeneous raw/normalized field snapshots from external tourism sources prior to admin verification.
  - `preference_intents.raw_tokens` (`JSONB`): Optional diagnostic trace of deterministic NL interpretation tokens.
- **Referential Integrity:** All foreign keys, `NOT NULL` constraints, `CHECK` constraints (e.g., `price_min <= price_max`, `latitude BETWEEN -90 AND 90`), and partial unique indexes are enforced at the database level.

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
