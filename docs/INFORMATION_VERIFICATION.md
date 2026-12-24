# LakbayLink — Information Verification & Lifecycle Workflow

## 1. Workflow Pipeline
`Source registration → Collection job → Source observation → Normalization → Duplicate scan → Admin verification queue → Approve & publish → Periodic revalidation`

## 2. Attribute-Level Evidence States
Each material amenity, atmosphere, and price tracks independent confirmation state:
- `confirmed_yes` (available / verified)
- `confirmed_no` (confirmed unavailable)
- `unknown` (missing / not yet confirmed — never treated as negative or positive)

## 3. Publication & Auditability
- Newly discovered records stay in `draft` or `pending_review` and are strictly excluded from all public discovery, search, recommendation, comparison, and map queries (`published()` scope).
- Every transition writes an immutable record to `publication_records` and `audit_logs` inside a database transaction.
- Sample/demonstration records carry `is_sample_data = true` and must never be seeded in production.
