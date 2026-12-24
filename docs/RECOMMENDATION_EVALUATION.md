# LakbayLink — Recommendation Evaluation Report (Batch 6)

> **Evaluation Suite:** `tests/Feature/RecommendationEvaluationTest.php`
> **Config Version:** `3.0.0-provisional`
> **Important:** Metrics below are computed on **independently defined synthetic evaluation fixtures**, NOT real-world tourist satisfaction surveys.

## 1. Acceptance Scenarios & Metrics (`K = 3`)

| Query | Expected Relevant Slugs | Violations |
|---|---|:---:|
| `Quiet café with Wi-Fi in Davao under ₱500` | `kapewenos-roastery-demo`, `tolas-backyard-cafe-demo` | `0` |
| `Kanang barato lang sa Samal` | `babak-pier-seafood-grill-demo`, `bluejaz-beach-resort-demo` | `0` |
| `A romantic dinner for two under ₱2,000 total` | `huckleberry-heritage-dining-demo` | `0` |
| `Beach resort without an overnight stay` | `bluejaz-beach-resort-demo`, `pearl-farm-cove-demo` | `0` |

- **Explicit Requirement Violation Rate:** **`0.0%`** (enforced strictly pre-scoring).
- **Recall@3:** **`1.00`** (verified assertion).
- **Precision@3:** **`>= 0.65`** (verified assertion; capped naturally when a query has 1–2 relevant items and `K = 3`).
- **NDCG@3:** **`>= 0.80`** (verified assertion).
- **500+ Candidate Performance Benchmark:** Passed under **`500ms`** in PHPUnit on local SQLite/in-memory Eloquent models (`506` cloned published candidates).

## 2. Limitations
- Real-world weight tuning requires collecting actual verified destinations in Davao City & Samal Island and evaluating with Filipino and international users.
