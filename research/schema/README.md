# LakbayLink Research Dataset Schema (v2.0)

This directory defines the standardized, API-independent JSON contract used by ChatGPT research campaigns (`R01`–`R12`) and consumed by LakbayLink's single idempotent importer:

```bash
php artisan lakbay:import-research research/<dataset>.json --dry-run
php artisan lakbay:import-research research/<dataset>.json --report=research/reports/latest-import.json
```

## Files

- `lakbaylink-research.schema.json` — JSON Schema Draft 2020-12 specification.
- `lakbaylink-research.example.json` — Representative valid dataset (do not import into `lakbaylink_dev`).

## Key Rules

1. **Required fields per destination record:** `name`, `category`, `sources`, `publication_recommendation`.
2. **Supported categories (`category`):** `dining`, `cafes`, `beaches`, `hotels`, `stays`, `nature`, `culture`, `recreation`.
3. **Supported cities (`city`):** `davao-city`, `samal-island`. New records must include a city keyword (`Davao` or `Samal`) in `address`.
4. **Supported mapped amenities (`amenities`):** `wifi`, `outlets`, `pool`, `parking`, `cottages`, `beachfront`, `aircon`, `accessible` (common synonyms such as `air conditioning`, `swimming pool`, `free parking`, `beach` are mapped automatically; unmapped items are preserved in verification notes).
5. **Supported price units (`prices[].unit`):** `per_person`, `per_night`, `entrance_fee` (alias `admission`), `day_tour`, `per_cottage`, `per_activity`, `per_group`.
   - Use `min: 0, max: 0` **only** for explicitly confirmed free admission.
   - Omit unknown prices entirely.
   - Put individual menu items inside `pricing_observations[]` so they are never misclassified as a `per_person` budget range.
6. **Evidence & source rules:**
   - Every imported record must have at least one valid `http://` or `https://` URL in `sources[]`.
   - Records with `sources: []` are skipped as discovery leads without creating verification records.
   - Never fabricate source URLs, operating status, prices, or coordinates.
7. **Matching existing records:**
   - Prefer supplying `existing_destination_id` and `existing_slug` from `research/exports/catalog_snapshot.json`.
   - Include known `aliases[]` to prevent duplicates across branch/renamed listings.
8. **Publication recommendations:**
   - Only independently reviewed `R-initial` records with verified sources, `operating_status: open` and a recommendation of `eligible`, `eligible_with_access_caveat` or `update_existing` may publish locally. Never assign this campaign to automated discoveries. Other v2 campaigns stage drafts and skip changes to published or archived listings pending administrative review.
   - `enrich_only`: preserves existing `publication_status` and `operating_hours`; adds missing fields/observations/prices only.
   - `hold`: never publishes; never unpublishes or overwrites an already-published destination's website when lookalike domains are flagged.
9. **Photography manifests (`media_manifest[]`):**
   - Always place photo candidates inside `media_manifest[]` (not `records[]`).
   - Include `target`, `scope` (`destination` or `collection`), `source_url`, `author`, `license`, and `license_url`.
