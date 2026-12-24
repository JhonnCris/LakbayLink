# LakbayLink — Information Architecture & User Journeys

> **Status:** Batch 0 (Initial IA — Pending Visual Direction Approval)

---

## 1. Navigation & Sitemap

### Public / Tourist Surface
- **`/` — Homepage:** Immediate search-first Discovery Composer, quick category entry points, featured verified experiences, curated Davao & Samal collections, and secondary discovery.
- **`/explore` — Explore & Contextual Discovery:** Active search context bar, contextual filter popovers (category-adaptive), adaptive editorial results grid, optional Resizable Map Split View, and contextual Comparison Dock (appears only when 2+ destinations are selected).
- **`/discover` — Personalized & Guided Discovery:** Displays interpreted user intent (editable preference chips), ranked recommendations with concise match explanations, optional 3-step guided refinement, and no-result recovery suggestions.
- **`/destinations/{slug}` — Destination Details:** Authentic photography gallery, essential overview, decision-support facts (verified price units, hours, location), amenities/accessibility/policies, transportation guidance, **Source & Verification provenance panel**, and related destinations.
- **`/saved` — Saved Destinations & Collections:** User collections, saved items, quick comparison trigger.
- **`/planner` & `/planner/{id}` — Trip Planner:** Trip overview, day-based itinerary timeline, accessible activity reordering, estimated expense & budget summary, destination notes, and privacy/sharing controls.

### Administrative Portal (Separate Data-Centric Interface)
- **`/admin` — Verification Dashboard:** Verification workload, stale-data alerts, pending research queue.
- **`/admin/destinations` — Destination & Publication Management:** CRUD, duplicate detection, publication state transitions.
- **`/admin/sources` — Source & Observation Queue:** Provenance tracking, source reliability, diff review.
- **`/admin/corrections` — Correction Requests & Audit Logs:** Public error reports and immutable change history.

---

## 2. Six-Level Content Hierarchy

Every tourist-facing screen enforces this strict priority:
1. **Level 1 — Orientation:** Breadcrumb/location context + primary navigation.
2. **Level 2 — Primary Interaction:** Discovery Composer / Search bar or primary screen action (e.g., Add to Itinerary).
3. **Level 3 — Primary Content:** Matched destinations or destination identity & overview.
4. **Level 4 — Decision-Support Information:** Price range + unit, location/distance, hours, verification status.
5. **Level 5 — Secondary Discovery:** Related experiences, curated collections, nearby alternatives.
6. **Level 6 — Contextual Actions:** Comparison dock, advanced filters, sharing controls (hidden until relevant).

---

## 3. Core Discovery Journeys (No Registration Required)

- **Method A — Direct Natural-Language Search:** User types *"Quiet café in Davao with Wi-Fi under ₱500"* or *"Kanang barato lang sa Samal"*. System parses intent into editable chips (Category, Location, Budget, Atmosphere, Amenities) and presents ranked results with match explanations.
- **Method B — Casual Exploration:** User clicks a category (Dining, Cafés, Stays, Beaches & Resorts, Nature & Adventure) or a curated collection without entering preferences.
- **Method C — Optional Guided Discovery (Max 3 Decisions):** For undecided users, a lightweight 3-step contextual flow adapts to the chosen category (e.g., *What kind of experience? → Budget range? → Atmosphere/Group?*), skippable at any step.
