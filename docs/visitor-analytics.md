# LakbayLink — Visitor Analytics Documentation

## 1. Architecture & Privacy Guarantees
- **First-Party Only:** Zero third-party analytics SDKs, advertising pixels, or paid trackers.
- **No Raw IP Storage:** `VisitorAnalyticsService` hashes an anonymous `HttpOnly` `SameSite=Lax` cookie (`ll_vid`) with HMAC-SHA256 using `APP_KEY`.
- **Strict Exclusions:** `isExcludedRequest()` ignores `/admin/*`, `/up`, `/api/*`, `/build/*`, `/images/*`, non-`GET` requests, and identifiable bots/headless crawlers.
- **PII Redaction:** `sanitizeSearchQuery()` scrubs email addresses (`[redacted-email]`) and phone/numeric strings (`[redacted-number]`) before storage.
- **Reporting Timezone:** Timestamps are stored consistently in UTC and reported in **`Asia/Manila`**.
- **Retention:** `php artisan lakbay:prune-analytics --days=90` (scheduled daily with `withoutOverlapping()`).

## 2. Metrics Distinction
| Metric | Classification | Source |
|---|---|---|
| Page views / Destination views | Measured | `analytics_events` |
| Unique / Returning visitors | Estimated | HMAC cookie `visitor_hash` |
| Avg. session duration | Estimated / Unavailable | Multi-hit session span (null on single-page sessions) |
| Zero-result searches | Measured | Sanitized `search_zero_results` events |
| Registered accounts | Measured | `users` table |

## 3. Access Control & Export
- Restricted to `auth` + `EnsureAdminRole` (with TOTP MFA challenge when `mfa_enabled = true`).
- CSV export (`/admin/analytics/export`) outputs aggregated stats only and is logged in `audit_logs`.
