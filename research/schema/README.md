# LakbayLink Research Dataset Schema (v2.0)

Place reviewed JSON datasets under `research/`. Use a separate JSON report under an existing `research/reports/` directory. The importer rejects parent traversal, symlink files, input overwrites and unrelated report targets before processing records. Only run the second command after reviewing the source evidence, publication authority and preview.

```bash
php artisan lakbay:import-research research/<dataset>.json --dry-run --report=research/reports/preview.json
php artisan lakbay:import-research research/<dataset>.json --report=research/reports/latest-import.json
```

Reserve `latest-import.json` for an actual import. If saving a report fails after commit, preserve the JSON printed to the console and verify the database before retrying. Repeated imports can still refresh hours, prices and amenities.

PostgreSQL allows one writing importer per database at a time. A competing import exits before writing records or its report. Retry after the first command finishes. A preview can still run and may see an older catalog. Use a separate report path for each concurrent preview.

For same-name branches, choose the correct existing ID or slug from the snapshot. If you supply both, they must identify the same record. A changed name needs a reviewed alias. A v2 `update_existing` record without a match cannot create a new listing. Keep unconfirmed fields in evidence notes. A reviewed transport note, accessibility detail or policy fills an empty field without replacing earlier guidance.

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
