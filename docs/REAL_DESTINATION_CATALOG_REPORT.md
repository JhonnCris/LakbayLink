# LakbayLink — Real Destination Catalog Report

## Local catalog on 2026-12-26

PostgreSQL contains 155 real listings. Of these, 126 are published, 27 are drafts and two are archived. The seven reviewed imports added 63 listings and published one existing draft. The earlier 62 publications were counted separately. Publication is local.

| Category | Published | Minimum |
| --- | ---: | ---: |
| Dining | 25 | 25 |
| Cafés | 20 | 20 |
| Beaches | 20 | 20 |
| Hotels | 20 | 20 |
| Stays | 10 | 10 |
| Nature | 10 | 10 |
| Culture | 11 | 10 |
| Recreation | 10 | 10 |

The [reviewed import files](../research/reports/) contain source URLs, branch decisions and qualifications. The [coverage export](../research/exports/coverage_gaps.json) counts all real rows, including unpublished ones. Only 20 have coordinates, nine have authorized photos and 26 have confirmed pricing. No structured accessibility or transport notes were counted. Prices and hours preserved as narrative evidence do not support hard filters.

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
