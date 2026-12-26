# LakbayLink — Implementation Roadmap

## C21 public browsing release 180fea7

The owner authorized public browsing on the existing service while email remains unreliable. The deployment and access rules in the latest [acceptance report](FINAL_ACCEPTANCE_REPORT.md) supersede the earlier staging restrictions below. Full tourist and business access remains gated on reliable email and account acceptance. Keep automated research subject to administrative review. Backup and recovery remain deferred.

## C21 admin and public access candidate

Integrated admin statistics, user controls, operational events and public discovery metadata into C21. Verify the updated restricted deployment before release. Public activation requires separate authorization. Backup and recovery remain deferred.

## C21 hosted account acceptance

Batch 8 restricted staging is authorized and active. Batch 9 public activation still requires separate approval. Current results and open gates are in the progress checkpoint and acceptance report.

## Core scope change after C17

Business owner management is part of the product. Enrollment, ownership decisions, establishment proposals, evidence privacy and administrative controls passed the [C18 local checks](FINAL_ACCEPTANCE_REPORT.md). Hosted Batch 8 work and Batch 9 remain paused. The local preparation recorded below does not authorize any hosted change.

> Local regression passed at C16. Production preparation is underway. Research follow-up and operational verification remain open. See the [checkpoint](../PROGRESS_CHECKPOINT.md) for evidence and next steps.

## Finalization sequence

1. Verify the local baseline. Completed at fe85b20.
2. Discovery and import safeguards tested. The first Wikidata pass covered 16 city/type combinations. Reconciliation continues alongside source review.
3. PostgreSQL confirmed 127 published after eight reviewed subsets. All category minimums met. Field enrichment, media identity checks and unresolved candidates remain ongoing.
4. [Architecture audit](ARCHITECTURE_AUDIT.md) covers domain dependencies and database keys. PostgreSQL now enforces coordinate and price ranges.
5. Search, bookmark persistence, proposal review, guest import and mobile research layouts corrected. Continue remaining workflow checks.
6. SQLite, PostgreSQL and isolated Chromium coverage expanded. Accessibility, operational security, evidence and performance checks remain open.
7. [Local acceptance](FINAL_ACCEPTANCE_REPORT.md) recorded at C16 with outstanding research, device and operational limitations.
8. **Production preparation** is in progress. See the [service review and blockers](PRODUCTION_READINESS.md). Evaluate Render, Neon, Mailjet and FreeDNS at ₱0 mandatory monthly cost. Prepare migration, backup, restore, monitoring and rollback procedures under [the acceptance requirements](finalization/04_ACCEPTANCE.md). Obtain approval before external changes.
9. **Production activation and operational verification** require explicit owner authorization. Record live workflow checks and recovery evidence before declaring launch. Keep IskoLink isolated.

## Original implementation phases

| Batch | Phase | Key Deliverables | Exit / Approval Gate |
|---|---|---|---|
| **Batch 0** | Discovery & Design Exploration | Environment/skill audit, Land-book/Awwwards/Refero research, IA, System Architecture, Initial ERD, 3 high-fidelity desktop+mobile visual concepts with Discovery Composer demo | **Owner Approval of Visual Direction** |
| **Batch 1** | Foundation | Laravel 13 init, PostgreSQL 18 + PHP extension setup, core migrations, auth + RBAC + admin MFA, approved Design System tokens, i18n setup, PHPUnit/Pest + Playwright CI | All foundation tests pass; migrations reversible |
| **Batch 2** | Tourism Discovery | Destination models, categories, public browse, search, category-adaptive filter popovers, destination detail + provenance view, responsive layouts (360px–1920px) | Guests browse/filter published items; unpublished hidden |
| **Batch 3** | Recommendation Engine | Deterministic EN/FIL/BIS NL interpreter, Discovery Composer, 3-step optional guided discovery, weighted scorer (25/25/20/15/10/5), mandatory constraint filtering, match explanations, no-result recovery | Deterministic unit/integration tests pass; explanations verified |
| **Batch 4** | Trip Organization | Saved destinations, collections, contextual Comparison Dock, Itinerary Timeline with accessible reordering, expense/budget summaries, private-by-default sharing | Persistence, calculations, and privacy controls verified |
| **Batch 5** | Administration & Verification | Separate data-centric Admin portal, source management, research & verification queues, duplicate detection, publication workflow, stale-data alerts, correction requests, immutable audit logs | Admin MFA & RBAC enforced; unapproved data stays hidden |
| **Batch 6** | QA & Refinement | Full functional, integration, Playwright visual/responsive, recommendation accuracy, DB integrity, security/SSRF, and WCAG 2.2 AA accessibility audits | Zero critical/high defects; visual inspection signed off |
| **Batch 7** | Deployment Readiness | Production config, zero-cost hosting evaluation, DB backup/recovery, HTTPS, transactional email, monitoring, privacy documentation, owner walkthrough | **Owner Authorization for Deployment** |
