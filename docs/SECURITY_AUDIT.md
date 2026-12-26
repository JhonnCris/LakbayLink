# LakbayLink — Security Audit Summary (Batch 6)

## Business access review

Server checks enforce verified email, role membership, current assignment and suspension. The administrator gate uses the role set by EnsureAdminRole. Generic publication, proposal acceptance and catalog editing require a non-owner administrator on managed listings. Production staff must enroll MFA. Requests use CSRF-protected web routes, explicit payload fields, separate throttles and at most 12 open submissions per account. Password changes rotate remember tokens and clear stored database sessions on recovery.

The browser converts PNG and JPEG to PNG. The server checks extension, detected type, file size, dimensions, PNG chunk checksums and bounded decompression, then strips ancillary metadata and recompresses pixels. It accepts static 8-bit RGB or RGBA only. Keep images within 1800 pixels on each axis and 900 KB. Proof uses encrypted database storage and an authorized, non-cacheable route. Public image reads require an approved photo and a currently public real destination. Proof never enters that endpoint. Reviewers must still inspect image content and rights.

The checks are local functional controls. No independent penetration test, identity-provider attestation or production monitoring result is claimed.

## 1. Verified Controls
- **Authentication & RBAC:** `/admin/*` guarded by `auth` + `EnsureAdminRole` (`403` for non-admin tourists, login redirect for guests).
- **RFC 6238 TOTP MFA:** `TotpMfaService` generates 32-char Base32 secrets, encrypts secrets at rest (`Crypt::encryptString`), bcrypt-hashes 8 one-time recovery codes, and hides sensitive attributes on `User`. `EnsureAdminRole` redirects enrolled admins (`mfa_enabled = true`) without `admin_mfa_verified` session flag to `/admin/mfa-challenge` (excluding challenge/verify routes); recovery codes are single-use and rejected on replay (verified by `SourceCollectionAndMfaTest`).
- **SSRF Protection (`SafeUrlValidator`):** Blocks `file://`, `ftp://`, `127.0.0.1`, `localhost`, `10.x`, `169.254.169.254`, and private IP ranges; `SourceCollectionService` disables redirects and caps response size at 1.5 MB.
- **Data Exposure & Privacy:** Trips default to `private`; shared links use 48-char random tokens + `X-Robots-Tag: noindex, nofollow` + instant revocation; `draft` destinations return `404` publicly.
- **HTTP Security Headers:** `X-Content-Type-Options: nosniff`, `X-Frame-Options: SAMEORIGIN`, `Referrer-Policy: strict-origin-when-cross-origin`, `Permissions-Policy`.
- **CSRF & Rate Limiting:** Laravel CSRF active on all state-changing routes; login (`10/min`), reset (`5/min`), and discovery API (`60/min`) throttled.
- **Audit Logging:** All admin source, collection, update, duplicate, publication, MFA, analytics CSV export, and resource quota config events logged immutably in `audit_logs`.
- **Analytics Privacy Exclusions:** `VisitorAnalyticsService::isExcludedRequest()` excludes `/admin`, `/up`, `/api/`, `/build/`, `/images/`, `/login`, `/register`, `/logout`, `/forgot-password`, `/reset-password`, `/email/verify`, `/account`, and `/shared/` so tokens, verification links, and private share URLs never enter `analytics_events`.

## 2. DNS-Rebinding & External Request Hardening (Completed)
- `SafeUrlValidator::resolveAndValidate()` resolves all IPv4/IPv6 DNS records prior to connection and blocks loopback (`127.0.0.0/8`, `::1`), RFC1918 private networks, CGNAT (`100.64.0.0/10`), `0.0.0.0/8`, link-local/cloud metadata (`169.254.0.0/16`, `fe80::/10`), IPv4-mapped IPv6 private addresses (`::ffff:127.0.0.1`), and `.localhost`/`.local`/`.internal` suffixes.
- `SourceCollectionService` **fails closed** if `ext-curl` / `CURLOPT_RESOLVE` is unavailable (no silent unpinned fallback), pins the validated IP via `\CURLOPT_RESOLVE`, disables redirects, enforces `5s` connect / `10s` request timeouts, validates TLS certificates (`verify => true` using local CA bundle `C:\xampp\apache\bin\curl-ca-bundle.crt`), and aborts responses exceeding `1.5 MB` during transfer via Guzzle's `progress` callback. Verified live against `https://tourism.davaocity.gov.ph` (`http_code: 200`, `ssl_verify_result: 0`, `job_id: 6` completed).
- `SourceCollectionService::extractRecords()` filters out generic website Schema.org types (`WebSite`, `WebPage`, `CollectionPage`, `Organization`, `BreadcrumbList`, `SearchAction`, `ImageObject`, `Person`, `ItemList`) so portal metadata never becomes destination records.
- `SecurityHeadersMiddleware` emits `Strict-Transport-Security` only when HTTPS or `production` environment is active, keeping local HTTP development functional.

## 3. Remaining Operational Hardening Before Public Launch
- Set `APP_URL=https://...` and `SESSION_SECURE_COOKIE=true` in Render environment variables.
