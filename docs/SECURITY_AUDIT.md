# LakbayLink — Security Audit Summary (Batch 6)

## C21 maintenance and release evidence

The staging scheduler uses TLS 1.3 with certificate and hostname verification. PostgreSQL confirmed no read permission for users or proof, no publication status updates and no shared application cache updates. Separate cache tables isolate locks and completion keys. Retention tasks require write permissions, so protect main and environment secrets. Lockfile audits returned no production Composer advisories and zero npm vulnerabilities. Docker Scout flagged 2 Critical and 33 High on Bookworm. The patched PHP 8.4 Apache Trixie build passed both Docker modes and reduced this to 2 Critical and 11 High with no listed fix. CVE-2026-151128 and CVE-2026-151129 affect Perl Module::Load. No direct application use found. A simulated Perl removal would also remove Apache. Keep the release gate closed.

## C21 admin and public access candidate

Account controls exclude staff and self. Suspended accounts cannot sign in or receive listing approval. Tests cover staff exclusions, session invalidation and approval denial. Public indexing is limited to public page routes and discovery files. No hosted security sign-off.

## C21 reviewer acceptance and analysis

The stale recovery fix is live in 5c7dc09. Reviewer enrollment timed out in the browser after the database committed. A fresh sign-in with TOTP succeeded. One-time recovery codes were not retained. The synthetic owner was denied admin review. Pending uploads were readable by the reviewer with private no-store headers and cleared on decisions. Simultaneous hosted MFA, storage after redeployment and independent release checks remain open.

## C21 MFA recovery correction

Two stale account snapshots reproduced recovery code reuse. The controller now checks the stored hash under a row lock and commits consumption and audit before granting the session. The regression failed before correction. Afterward 9 tests and 76 assertions passed on each of SQLite and PostgreSQL 18. This exercises stale reads, not simultaneous HTTP traffic. Confirm restricted rollout and hosted admin acceptance before closing the finding.


## C21 hosted account acceptance

Render 5581915 includes the account privacy changes and resend correction. Verified the password challenge, signed verification and reset token consumption. Review concurrent MFA recovery code consumption before release. Hosted authorization and privacy checks remain incomplete.

## C21 staging follow-up after 49f398b

Local changes clarify relationship types, guard missing business records and reject unsupported notification decisions. Isolated level 5 analysis still reports 57 findings. The last observed Render release was 7f43675. Verify deployment of the authentication fixes in 49f398b before closing any hosted controls.

### Earlier status

## C21 recovery review

The review targets [OWASP ASVS Level 2](https://owasp.org/www-project-application-security-verification-standard/) and [authentication guidance](https://cheatsheetseries.owasp.org/cheatsheets/Authentication_Cheat_Sheet.html). Coverage is partial. A staging password grants network access only. Guest, traveler, owner and staff permissions remain separate. Protect accounts, the catalog, staff actions, private files, backups and provider credentials across the browser, Apache, Laravel, PostgreSQL, email and automation boundaries.

| ID | Severity | Evidence and impact | Correction and verification |
| --- | --- | --- | --- |
| C21-01 | Medium | Registration returned different responses and sessions based on account existence. | Both paths now require sign-in. Duplicate submissions leave role membership unchanged. Local HTTP and browser tests passed. Timing differences from synchronous email remain possible. |
| C21-02 | Medium | Login accepted an intended address based on a partial origin match, risking external redirection. | Require the full local base followed by a path separator. The foreign-origin regression passed locally. |
| C21-03 | Medium | Recovery could return different account and invalid-token errors. | Invalid submissions now return the same token error. Known and unknown address regressions passed locally. |

These corrections require staging rollout and verification. No complete hosted ASVS assessment has been performed. Do not infer absence of other findings or hidden access from this review.

Gitleaks scanned 52 commits through recovery across local branches and tags. The remote advertised main only. All three historical matches were the same public guest-trip storage key. Redacted scans covered app, config, resources, tests, routes, docs, .github, public/build and storage/logs. The three new local environment files are ignored. Provider logs, CI logs, private exports and image layers still need separate review. Repeat the scan after changes. Audit both release locks and container packages before deployment and retest after dependency fixes.

For suspected compromise, restrict ingress, pause scheduled writes and retain restricted metadata without message bodies or tokens. Revoke the affected credential, replace only the scoped service secret, verify the old credential fails and invalidate affected sessions. Preserve the previous encryption key securely until private records can be recovered and re-encrypted. For database incidents restore privately, reconcile catalog and audit history, remove expired proof, verify permissions and test recovery before reopening access. Record incident ownership, impact, timeline and required notices.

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
