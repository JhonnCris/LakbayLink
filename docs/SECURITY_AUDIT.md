# LakbayLink — Security Audit Summary (Batch 6)

## 1. Verified Controls
- **Authentication & RBAC:** `/admin/*` guarded by `auth` + `EnsureAdminRole` (`403` for non-admin tourists, login redirect for guests).
- **RFC 6238 TOTP MFA:** `TotpMfaService` generates 32-char Base32 secrets, encrypts secrets at rest (`Crypt::encryptString`), bcrypt-hashes 8 one-time recovery codes, and hides sensitive attributes on `User`. `EnsureAdminRole` redirects enrolled admins (`mfa_enabled = true`) without `admin_mfa_verified` session flag to `/admin/mfa-challenge` (excluding challenge/verify routes); recovery codes are single-use and rejected on replay (verified by `SourceCollectionAndMfaTest`).
- **SSRF Protection (`SafeUrlValidator`):** Blocks `file://`, `ftp://`, `127.0.0.1`, `localhost`, `10.x`, `169.254.169.254`, and private IP ranges; `SourceCollectionService` disables redirects and caps response size at 1.5 MB.
- **Data Exposure & Privacy:** Trips default to `private`; shared links use 48-char random tokens + `X-Robots-Tag: noindex, nofollow` + instant revocation; `draft` destinations return `404` publicly.
- **HTTP Security Headers:** `X-Content-Type-Options: nosniff`, `X-Frame-Options: SAMEORIGIN`, `Referrer-Policy: strict-origin-when-cross-origin`, `Permissions-Policy`.
- **CSRF & Rate Limiting:** Laravel CSRF active on all state-changing routes; login (`10/min`), reset (`5/min`), and discovery API (`60/min`) throttled.
- **Audit Logging:** All admin source, collection, update, duplicate, publication, and MFA events logged immutably in `audit_logs`.

## 2. Remaining Hardening Before Public Launch
- Resolve DNS before outbound HTTP fetch in `SourceCollectionService` to prevent DNS-rebinding edge cases on shared hosting.
- Configure HTTPS (`APP_URL=https://...`, `SESSION_SECURE_COOKIE=true`, HSTS header).
