# LakbayLink — Requirements Traceability Matrix (RTM)

## Core business requirements

| Requirement | Implementation | Local acceptance evidence |
| --- | --- | --- |
| BO1 Account enrollment and recovery | AuthController, BusinessAccess, existing email and password broker | BusinessManagementTest checks signed verification, traveler conversion, reset token replay and suspension |
| BO2 Establishments | BusinessController, BusinessSubmissionRequest and ListingPublisher | Multiple establishments, scoped locations, prices, hours, amenities, photos, search and engagement checks |
| BO3 Claims and disputes | ListingWorkflow and ReviewController | Competing claims, explicit transfer, revision, stale edit, rejection and duplicate tests |
| BO4 Governance | Admin middleware, business controls, legacy catalog protections and audit events | Self-review and verifier denials, suspension, revocation, archive and managed importer tests |
| BO5 Private evidence | PrivateImages, encrypted proof and scheduled expiry | Tampering, cache headers, access checks, expiry, deletion and photo withdrawal |
| BO6 Integrity | Reversible migration and transaction locks | Catalog digests, two independent PostgreSQL connections and rollback tests |
| BO7 Interface | Business dashboard, listing form and staff queue | Isolated Chromium registration, review and revision at 360 and 1440 pixels. Physical devices remain untested. |

See the [current checkpoint](../PROGRESS_CHECKPOINT.md) and [acceptance requirements](finalization/04_ACCEPTANCE.md) for finalization. The earlier results below reflect their original test scope.

| Workflow | Current evidence | Remaining checks |
| --- | --- | --- |
| Guest trip import | TripPlanningTest and isolated Chromium confirm explicit saving, retention of unselected drafts and retry after a blocked request and a lost response after commit. Retry created no duplicate | Physical device checks |
| Public discovery | DiscoveryTest and Chromium cover name filters, language switching, map failures and bookmark persistence | Live tile delivery and broader accessibility checks |
| Review | AdminVerificationTest and Chromium cover publication and withdrawal. SourceCollectionAndMfaTest covers production-mode enrollment locally | Operational verification after approval |
| Research | [Catalog report](REAL_DESTINATION_CATALOG_REPORT.md) records actual imports, rights evidence and gaps | Further source and photo identity review |

## Historical results

| Req ID | Requirement Summary | Target Module / Artifact | Batch | Status | Verification Evidence |
|---|---|---|---|---|---|
| **R-01** | Search-first adaptive discovery without mandatory registration | `home.blade.php`, `explore.blade.php` | B1–B6 | **Passed** | Playwright guest flow + `49/49` PHPUnit |
| **R-02** | Direct NL search, casual exploration, optional 1-decision-at-a-time guide | `discovery-composer.blade.php`, `app.js` | B1–B6 | **Passed** | Playwright verified composer + `Step 1 of 3` |
| **R-03** | Deterministic EN/FIL/BIS/mixed NL interpreter + exclusions + units | `PreferenceInterpreter.php` | B1–B6 | **Passed** | Unit + feature + evaluation tests |
| **R-04** | Adaptive weighted engine (8 profiles) + P@K/Recall@K/NDCG@K + 500-item bench | `RecommendationEngine.php`, `RecommendationEvaluationTest.php` | B3, B6 | **Passed** | `0` violations, `Recall@3=1.0`, `<500ms` |
| **R-05** | Database-driven 8-category catalog, multi-category, provenance & status | `Destination`, `DemoCatalogSeeder`, `show.blade.php` | B2, B6 | **Passed** | Demo seeder guarded in production |
| **R-06** | Contextual filtering, quick preview, Leaflet map, comparison dock | `explore.blade.php`, `compare.blade.php` | B2–B6 | **Passed** | PHPUnit + Playwright passed |
| **R-07** | Publication-state enforcement (`published()` scope only) | `DestinationDiscoveryService`, `AdminController` | B2–B6 | **Passed** | Publish → `200`, unpublish → `404` |
| **R-08** | WCAG 2.2 AA baseline & 9-viewport responsive (`320px`–`1920px`) | `app.css`, `verify-batch6.mjs` | B1–B6 | **Automated Passed** | `29/29` viewport checks, `7/7` A11y audits (`0` issues); manual screen reader pending |
| **R-09** | Tourist auth, email verification, password reset, saved places, itineraries, exact-centavo budget, sharing, print | `app/Domains/TripPlanning/*` | B4, B6 | **Passed** | `TripBudgetCalculatorTest`, `TripPlanningTest`, `SourceCollectionAndMfaTest` |
| **R-10** | Admin portal, RBAC, TOTP MFA, SSRF-safe collection, proposed updates, duplicates, audit logs | `app/Domains/Administration/*`, `SafeUrlValidator.php` | B5, B6 | **Passed** | `49/49` PHPUnit + Playwright Admin screenshots |
