# LakbayLink — Security Audit Summary (Batch 6)

## 1. Verified Controls
- **Authentication & RBAC:** `/admin/*` guarded by `auth` + `EnsureAdminRole` (`403` for non-admin tourists, login redirect for guests).
- **RFC 6238 TOTP MFA:** `TotpMfaService` generates 32-char Base32 secrets, encrypts secrets at rest (`Crypt::encryptString`), bcrypt-hashes 8 one-time recovery codes, and hides sensitive attributes on `User`. `EnsureAdminRole` redirects enrolled admins (`mfa_enabled = true`) without `admin_mfa_verified` session flag to `/admin/mfa-challenge` (excluding challenge/verify routes); recovery codes are single-use and rejected on replay (verified by `SourceCollectionAndMfaTest`).
- **SSRF Protection (`SafeUrlValidator`):** Blocks `file://`, `ftp://`, `127.0.0.1`, `localhost`, `10.x`, `169.254.169.254`, and private IP ranges; `SourceCollectionService` disables redirects and caps response size at 1.5 MB.
- **Data Exposure & Privacy:** Trips default to `private`; shared links use 48-char random tokens + `X-Robots-Tag: noindex, nofollow` + instant revocation; `draft` destinations return `404` publicly.
- **HTTP Security Headers:** `X-Content-Type-Options: nosniff`, `X-Frame-Options: SAMEORIGIN`, `Referrer-Policy: strict-origin-when-cross-origin`, `Permissions-Policy`.
- **CSRF & Rate Limiting:** Laravel CSRF active on all state-changing routes; login (`10/min`), reset (`5/min`), and discovery API (`60/min`) throttled.
- **Audit Logging:** All admin source, collection, update, duplicate, publication, and MFA events logged immutably in `audit_logs`.

## 2. DNS-Rebinding & External Request Hardening (Completed)
- `SafeUrlValidator::resolveAndValidate()` resolves all IPv4/IPv6 DNS records prior to connection and blocks loopback (`127.0.0.0/8`, `::1`), RFC1918 private networks, CGNAT (`100.64.0.0/10`), `0.0.0.0/8`, link-local/cloud metadata (`169.254.0.0/16`, `fe80::/10`), IPv4-mapped IPv6 private addresses (`::ffff:127.0.0.1`), and `.localhost`/`.local`/`.internal` suffixes.
- `SourceCollectionService` pins the validated IP via `\CURLOPT_RESOLVE` when `ext-curl` is loaded, disables redirects, enforces `5s` connect / `10s` request timeouts, and caps responses at `1.5 MB` (verified with live fetch from `https://tourism.davaocity.gov.ph` and `SafeUrlValidatorTest` regression tests).
- `SecurityHeadersMiddleware` emits `Strict-Transport-Security` only when HTTPS or `production` environment is active, keeping local HTTP development functional.

## 3. Remaining Operational Hardening Before Public Launch
- Enable `ext-curl` in production container (or local `php.ini`) so connection-time `CURLOPT_RESOLVE` IP pinning is active alongside DNS pre-validation.
- Set `APP_URL=https://...` and `SESSION_SECURE_COOKIE=true` in Render environment variables.
