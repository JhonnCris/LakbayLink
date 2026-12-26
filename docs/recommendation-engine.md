# LakbayLink — Adaptive Weighted Recommendation Engine

> **Config Version:** `3.0.0-provisional` (`config/recommendation.php`)
> **Architecture:** Deterministic, zero paid-AI dependency, independently testable domain module under `app/Domains/Recommendation/`.

---

## 1. 12-Stage Processing Pipeline
1. **Preference Collection:** Natural-language search, category browse, 1-decision-at-a-time guided composer (max 3 decisions), contextual filters.
2. **Natural-Language Interpretation (`PreferenceInterpreter`):** EN / Filipino / Bisaya / mixed queries — extracts categories, locations, budgets + units, group sizes, atmospheres, amenities, dietary & accessibility needs, and explicit exclusions.
3. **Preference Normalization:** Strictly separates `explicit`, `soft`, `exclusions`, `suggestions`, and `unspecified`.
4. **Explicit Requirement Validation:** Hard filters applied **before** scoring (location, category, explicit exclusions, comparable numeric budgets, `confirmed_yes`-only mandatory amenities/dietary/accessibility).
5. **Candidate Retrieval (`DestinationDiscoveryService`):** Fetches ALL eligible `published()` records (never ranks arbitrary pagination slices).
6. **Category-Adaptive Evaluation:** Selects the matching weight profile (`general`, `dining`, `cafes`, `accommodation`, `beaches`, `nature`, `culture`, `recreation`).
7. **Evidence Confidence Evaluation:** Bounded `0.0–1.0` score calculated separately from relevance so sparse items do not outrank well-evidenced matches.
8. **Weighted Scoring:** Normalizes dimension scores strictly across **applicable & specified** preference dimensions (zero division-by-zero safe).
9. **Deterministic Ranking:** Combined sort key `(0.90 × relevance) + (0.10 × evidence)` with stable tie-breaking by `official_name` then `id`. Round-robin category diversity applied **only** for broad/unspecified category searches.
10. **Explanation Generation:** Concise, evidence-backed summary + expandable **"Why?"** breakdown (zero arbitrary match percentages in normal UI).
11. **Presentation:** Confirmed matches separated strictly from **"May fit — needs confirmation"** (where a mandatory attribute is `unknown`).
12. **Optional Refinement:** Clickable suggested refinements without silently modifying the user's search.

---

## 2. Provisional Weight Profiles (`config/recommendation.php`)

| Dimension | General | Dining | Cafés | Accommodation | Beaches | Nature | Culture | Recreation |
|---|---:|---:|---:|---:|---:|---:|---:|---:|
| Budget | 25 | 25 | 25 | 30 | 25 | 20 | 15 | 25 |
| Experience & Interests | 25 | 30 | 20 | 10 | 20 | 30 | 35 | 30 |
| Atmosphere | 20 | 20 | 25 | 15 | 20 | 20 | 20 | 15 |
| Location | 15 | 10 | 10 | 15 | 20 | 15 | 15 | 15 |
| Amenities & Suitability | 10 | 10 | 15 | 25 | 10 | 10 | 10 | 10 |
| Quality Signals | 5 | 5 | 5 | 5 | 5 | 5 | 5 | 5 |

*Note: Provisional weights — not yet empirically validated with real tourists.*

---

## 3. Budget Evaluation Rules (`BudgetEvaluator`)
- Preserves original currency (`PHP`) and pricing unit (`per_person`, `per_night`, `entrance_fee`, `day_tour`, `per_cottage`, `per_activity`, `per_group`).
- Never directly compares incompatible units (e.g., `per_night` vs. `per_person`).
- Converts `total` group budgets to per-person equivalent **only** when group size is known (e.g., `"romantic dinner for two under ₱2,000 total"` → `₱1,000/person`).
- Soft affordability (`"barato"`, `"affordable"`, `"mura"`) uses category-relative benchmarks for **soft ranking only** — never hard exclusion.

---

## 4. Limitations & Known Unsupported Expressions
- Deterministic dictionary parser does not handle complex multi-clause prose, sarcastic phrasing, or arbitrary street-level geocoding.
- Unrecognized queries fall back cleanly (`has_unsupported_hint = true`) without inventing preferences.
- Synthetic evaluation metrics verify architectural correctness and requirement compliance, not real-world tourist satisfaction.
