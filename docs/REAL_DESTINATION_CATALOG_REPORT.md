# LakbayLink — Real Destination Catalog Report

> **Date:** 2026-12-24
> **Status:** Pipeline Ready · **0 Real External Listings Published Yet (All 12 local DB rows are `is_sample_data = true` synthetic demo records)**

## 1. Transparent Status
- **Live Collection Pipeline:** `SourceCollectionService` is implemented and **verified against controlled JSON-LD and JSON fixtures** (`SourceCollectionAndMfaTest`), proving:
  - Extraction → `source_observations` staging → `draft`-only candidate insertion → duplicate detection → `proposed_updates` diff creation → admin review → immediate public visibility on approve.
- **Why Live Crawling Was Not Executed Here:** The command sandbox has no outbound access to live Davao/Samal establishment websites, and authorized source URLs/licensing must be approved by the owner inside `/admin/sources`.
- **Target Initial Catalog (for Owner Research via `/admin/sources`):**
  - Recommended permitted starting sources: Department of Tourism (Region XI), City Tourism Operations Office Davao, IGACOS Tourism Office, OpenStreetMap Overpass extracts, and official establishment websites publishing Schema.org JSON-LD.
  - All discovered records stay in `draft` until reviewed and approved by the owner.
- **Photography Rule:** No illustrative stock photos may be published as authentic photography of real establishments.
