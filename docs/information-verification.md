# LakbayLink — Information Verification & Lifecycle Workflow

## 1. Workflow Pipeline
`Source registration → Collection job → Source observation → Normalization → Duplicate scan → Admin verification queue → Approve & publish → Periodic revalidation`

## 2. Attribute-Level Evidence States
Amenity confirmations distinguish three states.
- `confirmed_yes` (available / verified)
- `confirmed_no` (confirmed unavailable)
- `unknown` (missing / not yet confirmed — never treated as negative or positive)

## 3. Publication & Auditability
- Newly discovered records stay in `draft` or `pending_review` and are strictly excluded from all public discovery, search, recommendation, comparison, and map queries (`published()` scope).
- Administrative transitions write publication history and an audit entry in one transaction. Approval also records the reviewer and evidence. See the [review process](administration.md).
- For prices, preserve the amount, unit and estimate flag. An absent price remains unknown. An active dispute excludes the listing's price and pin from traveler decisions and excludes hours from confirmed coverage. The original rows remain available for review.
- Sample/demonstration records carry `is_sample_data = true` and must never be seeded in production.
