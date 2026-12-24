# LakbayLink — Administration Portal & RBAC

> **Portal Route:** `/admin` (separate data-centric layout `layouts/admin.blade.php`, `noindex, nofollow`)
> **Middleware:** `auth` + `EnsureAdminRole` (`admin` or `verifier` role required; guests → `/login`, non-admin tourists → `403 Forbidden`)

## 1. Permission Matrix

| Capability | Tourist | Verifier | Admin |
|---|:---:|:---:|:---:|
| Public discovery & trip planning | Yes | Yes | Yes |
| Access `/admin` & queues | No (403) | Yes | Yes |
| Approve / publish / unpublish destinations | No | Yes | Yes |
| Register / toggle sources (SSRF-checked) | No | Yes | Yes |
| Scan / resolve duplicate candidates | No | Yes | Yes |
| Inspect immutable audit logs | No | Yes | Yes |

## 2. Provisioning & MFA Readiness
- No default administrative credentials are hardcoded in seeders or code.
- `users.mfa_enabled` and `users.totp_secret` columns are migrated for TOTP MFA enrollment before public production launch.
- Solo-operator friendly: a single authorized administrator can approve and publish verified listings without multi-person bottlenecks.
