# LakbayLink — Security Audit Summary (Batch 6)

## C21 guest release on the LakbayLink domain · 27 December 2026

Render reported `f5c9a58` live. Its startup package-list and Expat SHA-256 fingerprints matched the local release image (prefixes `1a64e0c62771` and `af8841f93ddf`). Docker Scout reported zero Critical and High findings locally. The exact hosted OCI digest was unavailable, so this is component and source evidence only. Gitleaks checked the staged diff, built public assets and release commits. A separate protected-value check found no matches in the staged text or built JS and CSS.

Production HTTPS, HSTS, secure HttpOnly SameSite Lax session, staff MFA challenge, role gating, logout, private noindex and unpublished detail checks passed. The release container rejects debug mode. Registration and recovery stay paused. The image publication transaction checked the catalog fingerprint before and after writing, and the reviewed files matched deployed hashes. No new account-enabled security claim is made.

## C21 public browsing release 180fea7

The public release permits guest routes and staff sign-in. A separate Secure, HttpOnly, SameSite=Lax session cookie isolates browsing sessions from the restricted deployment. Clean browser checks confirmed HSTS, staff redirects on admin and business routes, MFA before the review queue, and a login redirect after logout. Registration and password recovery returned 503. Draft and archive probes returned 404. No verification evidence remained on decided requests in the database check.

The 8986545 Scout scan found zero Critical and zero High findings in 165 packages. Render logged matching package and patched Expat fingerprints. Scout found zero Critical and zero High findings in 165 packages on the clean 180fea7 image (local digest prefix `333d48ed0348`). Both SHA-256 values matched the Render startup log at 21:06:01 Manila time, four seconds before the live event. These checks do not establish byte identity. Render did not expose the Git build's final image digest. Recheck package fingerprints and rescan after future builds.

## C21 operator monitoring and email acceptance 8f3b312

Local image ff3ba02d4b07 at 8f3b312 had 165 packages, zero Critical and zero High findings. Render startup fingerprints matched sorted package versions and patched Expat, without an independent hosted image digest. The staging scheduler role cannot insert destinations, change publication status, set proposal status on insert or update observation review status. PostgreSQL pending defaults apply. The runner can record evidence, job progress and system audit metadata. No direct ownership edits. DNS registration used a reserved documentation address, never a home IP. Wildcards disabled.

## C21 Explore release e22921c

Local Scout scan of 7e453b38faf8 covered 165 packages with zero Critical or High findings. Restricted Render startup on e22921c matched both local SHA-256 fingerprints (sorted apk package versions 1a64e0c62771 and libexpat af8841f93ddf, prefixes shown). No hosted manifest digest or downloadable image verified. Do not report an independent hosted scan.

## C21 restricted runtime 24c3aba

Docker Scout reported zero Critical and High findings across 165 packages in local linux/amd64 image 3fe709ef294b (135 MB) with the worker home fix. Render rebuilt from 24c3aba. Its exact image digest was not independently scanned. No severity overrides. Recheck upstream Expat releases before removing backports. Staging denied anonymous root access and returned noindex. Neon had zero retained proofs on decided requests.

## C21 container release gate

The local reproduction of the previous PHP 8.4 Apache Trixie image contained all four source packages below. Scout listed no fixed Trixie version for any of these findings. Render does not expose the running package inventory through the Free dashboard. Treat a local rebuild and a hosted deploy as separate evidence.

| Debian advisory | Original severity | Previous source package | Affected path |
|---|---|---|---|
| [CVE-2026-151128](https://security-tracker.debian.org/tracker/CVE-2026-151128) | CRITICAL | perl@5.40.1-6+deb13u1 | Module::Load remote loading |
| [CVE-2026-151129](https://security-tracker.debian.org/tracker/CVE-2026-151129) | CRITICAL | perl@5.40.1-6+deb13u1 | Module::Load path handling |
| [CVE-2026-148636](https://security-tracker.debian.org/tracker/CVE-2026-148636) | HIGH | perl@5.40.1-6+deb13u1 | CPAN YAML parsing |
| [CVE-2026-141595](https://security-tracker.debian.org/tracker/CVE-2026-141595) | HIGH | expat@2.9.0-1~deb13u1 | Attribute processing |
| [CVE-2026-137992](https://security-tracker.debian.org/tracker/CVE-2026-137992) | HIGH | expat@2.9.0-1~deb13u1 | Duplicate attribute handling |
| [CVE-2026-141596](https://security-tracker.debian.org/tracker/CVE-2026-141596) | HIGH | expat@2.9.0-1~deb13u1 | Parser suspension |
| [CVE-2026-118370](https://security-tracker.debian.org/tracker/CVE-2026-118370) | HIGH | expat@2.9.0-1~deb13u1 | Attribute arithmetic |
| [CVE-2026-117610](https://security-tracker.debian.org/tracker/CVE-2026-117610) | HIGH | expat@2.9.0-1~deb13u1 | External entity state |
| [CVE-2026-144714](https://security-tracker.debian.org/tracker/CVE-2026-144714) | HIGH | krb5@1.21.3-5+deb13u2 | KDC memory |
| [CVE-2026-137717](https://security-tracker.debian.org/tracker/CVE-2026-137717) | HIGH | krb5@1.21.3-5+deb13u2 | KDC stack |
| [CVE-2026-144713](https://security-tracker.debian.org/tracker/CVE-2026-144713) | HIGH | krb5@1.21.3-5+deb13u2 | Cross-realm trust |
| [CVE-2026-144715](https://security-tracker.debian.org/tracker/CVE-2026-144715) | HIGH | krb5@1.21.3-5+deb13u2 | KDB entry handling |
| [CVE-2026-159452](https://security-tracker.debian.org/tracker/CVE-2026-159452) | HIGH | sqlite3@3.46.1-7+deb13u2 | SQLite FTS5 |

- Perl modules were installed but no application invocation was found. Upstream fixes are Module::Load 0.40 and CPAN::Meta::YAML 0.021. The Alpine runtime omits Perl entirely.
- The previous PostgreSQL client pulled in Kerberos libraries. There was no local KDC, administration server or configured realm trust. All four fixes are in MIT krb5 1.22.4. The replacement client does not install krb5.
- The old PHP runtime exposed SQLite even though staging uses PostgreSQL. No user-controlled FTS5 database was identified. SQLite 3.55.0 fixes the issue. The production image now omits SQLite. Local SQLite tests remain available outside that image.
- Apache links Expat. No WebDAV or untrusted XML endpoint was identified. PHP uses libxml. The two 2.9.0 findings are fixed in 2.11.0. The three newer findings still affect 2.11.0 even though Scout missed them on Alpine. The build applies checksum-pinned upstream [137992](https://github.com/libexpat/libexpat/pull/1537), [141595](https://github.com/libexpat/libexpat/pull/1535) and [141596](https://github.com/libexpat/libexpat/pull/1545) fixes. Only the test registration context was adapted to 2.11.0. Both new suspension tests are registered. CTest passed and the loaded library hash changed. No fixed stable release was available for these three at review. Reassess when the Alpine package changes, then retire backports once verified.
- Local linux/amd64 image 41b38e3384da passed the upstream suite, Apache syntax and production dependency checks. Scout scanned 165 packages with zero Critical or High matches. The package database still labels the patched shared object 2.11.0-r0. Check the actual runtime linkage and build evidence on future updates.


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
