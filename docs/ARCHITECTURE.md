# LakbayLink — System Architecture

## Business owners and establishment management

Business management is part of the Laravel application. The account keeps its traveler role and can add business_owner. Signed email verification gates the owner workspace. The established administrator group also admits verifiers, so business review requires a second, administrator-only role check. The current owner cannot use staff tools to modify their own listing.

The Business domain owns participation, evidence, submissions and assignment. ListingWorkflow serializes decisions with account and destination row locks. ListingPublisher updates the existing destination, its primary category, confirmed amenities, hours and primary rate inside the same transaction. A claim only associates an existing listing. Tourism services covers guides, agencies, transport, souvenir shops and other providers without changing the eight campaign targets.

Public discovery reads published destinations. Approved owner photographs use a separate read-only image endpoint with current publication checks. Research collection can still propose changes. The importer skips managed listings, including suspended and revoked assignments. Manual review is required to resume changes. See [access rules](administration.md), [schema](DATABASE_ERD.md) and [verification](FINAL_ACCEPTANCE_REPORT.md).

> Historical design proposal. See the [implementation audit](ARCHITECTURE_AUDIT.md) for current structure and measured findings.
> **System Title:** LakbayLink: A Preference-Based Tourism Discovery and Personalized Travel Planning System

---

## 1. Environment Compatibility & Discovery Findings

Inspected local development environment on `2026-12-24`:

| Component | Detected Version / State | Compatibility Notes |
|---|---|---|
| **PHP** | `8.5.12` (`C:\xampp\php\php.exe`) | Supported for Laravel 13. **Action required in Batch 1:** Enable `pdo_pgsql`, `pgsql`, and `intl` extensions in `php.ini` (currently not loaded in `php -m`). |
| **Composer** | `2.9.4` | Ready for Laravel 13 project initialization. |
| **Node.js / npm** | `v24.22.3` / `11.19.1` | Ready for Vite, Tailwind CSS, Alpine.js, TypeScript, and Playwright. (`pnpm` is not installed; `npm` will be used.) |
| **PostgreSQL** | `18` (`C:\Program Files\PostgreSQL\18`) | Installed locally; `psql` not yet in system `PATH`. PostGIS availability to be verified during Batch 1 DB setup. |
| **Git** | `2.51.0` | Ready for version control and CI integration. |
| **Workspace** | `c:\Users\jhonn\Downloads\LakbayLink` | Clean directory; no existing application code. |

---

## 2. Architectural Style: Modular Monolith

LakbayLink adopts a **Domain-Oriented Modular Monolith** built on **Laravel 13**, **PostgreSQL 18**, **Blade + Tailwind CSS + Alpine.js + Vite** (with **TypeScript** for complex interactive modules such as the Discovery Composer, Map Split View, and Itinerary Timeline).

### Domain Modules

```
app/
├── Domains/
│   ├── Discovery/          # Public browsing, search, contextual filters, collections, map queries
│   ├── Recommendation/     # Deterministic NL interpreter (EN/FIL/BIS), weighted scoring, explanations
│   ├── Destinations/       # Destination profiles, media/licensing, pricing, hours, provenance
│   ├── TripPlanning/       # Saved destinations, user collections, itineraries, budget summaries, sharing
│   ├── Administration/     # RBAC, MFA, research queue, verification queue, duplicate detection, audit logs
│   └── Shared/             # I18n, currency/unit formatting, SSRF-safe HTTP client, value objects
```

### Boundary Rules
- **Thin HTTP Controllers / Livewire or Blade+JSON endpoints:** Controllers handle request validation (Form Requests), authorization (`Policies`), and response formatting only.
- **Service & Action Layer:** Cross-model workflows (e.g., `InterpretPreferenceQuery`, `RankDestinations`, `PublishVerifiedDestination`, `CalculateItineraryBudget`) live in domain services.
- **Strict Publication Boundary:** Public `Discovery` and `Recommendation` queries MUST scope strictly to `publication_status = 'published'`. Unpublished, pending, or rejected records are inaccessible outside `Administration`.
- **Zero Paid-AI Dependency:** Core NL preference interpretation and weighted recommendation scoring are 100% deterministic and self-contained.

---

## 3. Architectural Decision Records (ADRs)

### ADR-001: Modular Monolith over Microservices
- **Context:** Initial MVP covers Davao City, Samal Island, and nearby Davao Region, targeting zero mandatory monthly hosting costs.
- **Problem:** Need clean domain separation without distributed-systems overhead.
- **Selected Decision:** Laravel 13 modular monolith with domain namespaces under `app/Domains/`.
- **Trade-offs:** Single deployment unit and shared DB; requires disciplined module boundaries to avoid cross-domain coupling.
- **Reversibility:** High — domain services communicate via explicit DTOs/contracts and can be extracted later if scale demands.

### ADR-002: Server-Rendered Blade + Alpine.js + Selective TypeScript over Full SPA
- **Context:** Tourism discovery requires strong SEO, fast initial paint, progressive disclosure, and international accessibility (WCAG 2.2 AA).
- **Problem:** Full client-side SPAs add bundle weight, state-sync complexity, and SEO/SSR overhead without functional necessity.
- **Selected Decision:** Laravel Blade templates for server-rendered pages, Tailwind CSS with semantic design tokens, Alpine.js for lightweight reactivity, and TypeScript modules (bundled via Vite) for the Discovery Composer, Resizable Map Split View, and Itinerary Timeline.
- **Trade-offs:** Interactive widgets use progressive enhancement + JSON endpoints rather than a single client router.
- **Verification:** Playwright browser tests across 360px–1920px viewports + keyboard/screen-reader checks.

### ADR-003: Deterministic Multilingual NL Interpreter (EN / Filipino / Bisaya)
- **Context:** Users search naturally in English, Filipino, or Bisaya (e.g., *"Kanang barato lang"*, *"Quiet café with Wi-Fi under ₱500"*).
- **Problem:** Paid LLM APIs violate the zero-mandatory-cost constraint and introduce latency, non-determinism, and external failure modes.
- **Selected Decision:** Rule-based tokenizer + synonym/phrase dictionary + negation/constraint parser + currency/budget extractor (`InterpretPreferenceQuery`), returning structured `PreferenceIntent` DTOs with confidence/ambiguity flags so users can inspect and edit interpreted chips.
- **Trade-offs:** Requires curated dictionary maintenance for regional expressions; less flexible for arbitrary prose than an LLM, but deterministic, fast (<5ms), testable, and free.

### ADR-004: Weighted Content-Based Recommendation with Hard Constraint Filtering
- **Context:** Provisional weights: Budget (25%), Category/Interest (25%), Atmosphere (20%), Location (15%), Reliable Quality Indicators (10%), Amenities (5%).
- **Selected Decision:** Two-stage pipeline:
  1. **Mandatory Constraint Filter:** Exclude destinations failing confirmed mandatory requirements. Unknown attributes NEVER pass a mandatory requirement.
  2. **Normalized Weighted Scorer:** Normalize weights across *applicable and specified* preferences only, so establishments with more recorded attributes are not unfairly favored, and unknown != negative.
- **Trade-offs:** No arbitrary percentage scores shown to users; instead, concise human-readable match explanations are generated from top contributing factors.

### ADR-005: PostgreSQL 18 as Primary Relational Store
- **Context:** Complex relational data (provenance, verification, multi-unit pricing, itineraries, audit logs) + geographic coordinates.
- **Selected Decision:** PostgreSQL 18 with BCNF-aligned schema, strict foreign keys, check constraints, and `tsvector` full-text search. PostGIS will be enabled if available in the local PostgreSQL 18 installation; otherwise, indexed `latitude`/`longitude` with Haversine distance calculation provides zero-dependency spatial filtering.

---

## 4. Security, Privacy & Verification Architecture

- **Authentication & RBAC:** Laravel session auth with email verification, password recovery, and mandatory TOTP MFA for administrative roles.
- **SSRF Protection:** Automated source retrieval validates URLs against allowlisted schemes (`https`), blocks private/loopback/link-local IP ranges, and disables open redirects.
- **Auditability:** Immutable `audit_logs` table recording actor, role, action, target entity, before/after state diff, IP/user-agent, and timestamp.
- **Privacy-by-Design:** Guest discovery requires zero registration. Personalization is opt-in, transparent, resettable, and overridden by current explicit search intent. Itineraries default to `private`.
