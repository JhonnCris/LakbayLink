# LakbayLink — Real Destination Catalog Report

## Local catalog on 2026-12-26

PostgreSQL contains 156 real listings. Of these, 127 are published, 27 are drafts and two are archived. Eight reviewed imports added 64 listings and published one existing draft. The earlier 62 publications were counted separately. Publication is local.

| Category | Published | Minimum |
| --- | ---: | ---: |
| Dining | 25 | 25 |
| Cafés | 20 | 20 |
| Beaches | 20 | 20 |
| Hotels | 20 | 20 |
| Stays | 10 | 10 |
| Nature | 10 | 10 |
| Culture | 12 | 10 |
| Recreation | 10 | 10 |

The [coverage export](../research/exports/coverage_gaps.json) counts all 156 real rows. It excludes disputed pins, prices and hours. There are 19 coordinate pairs and 28 listings with hours. Of 26 priced listings, 24 have estimates. Only People's Park Davao and Museo Dabawenyo Event Center have dated, non-estimated prices, both free. These are stored classifications, not fresh confirmations.

The snapshot lists 97 possible operator websites. All 27 government links remain in source evidence. There are 58 phone numbers, 33 email addresses, 24 listings with amenities, four with policies and nine with authorized photos. Davao City has 98 publications and 19 drafts. Samal has 29 publications and eight drafts.

[Subset 09](../research/reports/reviewed-local-09.json) enriched two existing places without publishing any. [Park Inn](https://www.radissonhotels.com/en-us/hotels/park-inn-davao/contact) and [Pearl Farm](https://pearlfarmresort.com/experience/) now have transport guidance and access notes. Neither note establishes wheelchair access. Four source observations remain pending. The [import report](../research/reports/latest-import.json) records the write.

Pearl Farm remains published with disputed evidence. Its stored pin is roughly 11 km from the [mapped resort](https://mapcarta.com/W32428159). The operator describes boat transfers but the review could not confirm the saved day-tour prices or hours. After subset 09, `PearlFarmEvidenceSeeder` recorded this finding without removing historical rows. Exclude the pin from maps and the price from budget calculations pending review. Do not substitute the mainland marina or Isla Malipano.

The [National Museum](https://www.nationalmuseum.gov.ph/nmp-davao/) describes a floor reserved for Museo Dabawenyo at People's Park. [Davao City](https://davaocity.gov.ph/local-government/museo-dabawenyo-event-center-opens-exhibit-a-history-of-davao-city-in-50-objects/) lists the city museum's event center on Mabini Street. Subset 08 preserves the People's Park URL and adds a separate visitor location for the city exhibit. After importing that subset locally, we ran `php artisan db:seed --class=MuseumMediaSeeder` to associate the two Museo Dabawenyo exhibit photos with the city museum. Their filenames remain unchanged. Camera positions are not visitor entrance coordinates.

The [Commons audit](../research/reports/commons-media-audit.json) records source pages, original URLs, creators, licenses and checksums. All 17 local originals matched Commons imageinfo checksums and license identifiers. Sixteen use CC BY-SA 4.0 and one uses CC0. Keep attribution, source and license links with the photos. Document changes and retain the applicable share-alike terms on adaptations. This check does not certify every caption or every image's precise location.

The 17 reviewed JPEG originals total 77,240,646 bytes. The corresponding WebP sets total 941,722 bytes for cards and 3,349,940 bytes for details. These are aggregate file sizes. The offline command `node scripts/build-photo-variants.mjs` checks each original against the manifest, scales the longest side to at most 640 or 1440 pixels and converts to WebP. The two display versions retain each source photo's license. Keep the original file and credit record alongside the display copies.

Retain holds on unresolved branches and access, including Cavanico, Tala Cafe and Swiss Deli Matina. Confirm current operation before reconsidering Luna de Samal, whose website described a planned opening. Do not use the master as a blind production import.

## Historical baseline on 2026-12-24

## 1. Transparent Status
- **Live Collection Pipeline:** `SourceCollectionService` is implemented and **verified against controlled JSON-LD and JSON fixtures** (`SourceCollectionAndMfaTest`), proving:
  - Extraction → `source_observations` staging → `draft`-only candidate insertion → duplicate detection → `proposed_updates` diff creation → admin review → immediate public visibility on approve.
- **Why Live Crawling Was Not Executed Here:** The command sandbox has no outbound access to live Davao/Samal establishment websites, and authorized source URLs/licensing must be approved by the owner inside `/admin/sources`.
- **Target Initial Catalog (for Owner Research via `/admin/sources`):**
  - Recommended permitted starting sources: Department of Tourism (Region XI), City Tourism Operations Office Davao, IGACOS Tourism Office, OpenStreetMap Overpass extracts, and official establishment websites publishing Schema.org JSON-LD.
  - All discovered records stay in `draft` until reviewed and approved by the owner.
- **Photography Rule:** No illustrative stock photos may be published as authentic photography of real establishments.
