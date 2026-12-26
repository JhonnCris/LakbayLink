# LakbayLink — Administration Portal & RBAC

From Catalog, create a draft or edit an undisputed draft or pending entry. Include the city and an evidence note. Changes return to verification. If someone else saves first, reload and compare their changes before resubmitting. Published and archived entries stay outside this editor.

## Research intake

Choose **Import drafts** under Research. Upload a JSON file up to 256 KB with string `schema_version` set to `2.0` and a `records` list of 1–100 entries. The importer takes only `name`, `category` (active slug), `address` and `sources` (1–5 public HTTP or HTTPS URLs). An optional `city` slug must match the address. Leave out credentials and private data.

Review the preview and confirm within ten minutes in the same session. A new preview replaces the previous one. Import checks for matches again, skips existing listings and creates private drafts. Repeated entries may reduce the actual count. Use the verification queue to review evidence before publication. The file report table lists completed CLI imports. Web imports record counts in the audit log.

Under **Review photography**, inspect the Commons file and license, check the subject and rights, then record the reason for approval or rejection. Each decision applies to that version of the manifest entry and its stated scope. A collection photo cannot establish the identity of a destination. This step leaves public media unchanged.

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
- Seed roles before provisioning. Use `php artisan lakbay:create-admin <email>` with a new, owner-controlled address and enter the password at the prompt. The command marks the address verified, so confirm ownership first. Account creation and role assignment share one transaction. Neither provisioning command resets passwords or promotes existing users.
- In production, administrators and verifiers must enroll at `/admin/security` before accessing review tools. Store the one-time recovery codes offline. Sign in again and test the challenge before relying on this account. Production blocks MFA removal. Enrollment remains optional locally.
- Solo-operator friendly: a single authorized administrator can approve and publish verified listings without multi-person bottlenecks.

## 3. Review a destination

Open `/admin/queue` from the catalog. Compare source observations with the name, branch, address, category and visitor access. Check duplicate candidates before approving. Record the source, date and findings in the review field. Confirm current visitor access only when the evidence supports it. A confirmed review changes an unconfirmed operating status to open. Seasonal listings retain their status.

The server blocks pending duplicates, disputed evidence, closed listings, missing addresses and direct publication from the archive. The review note, reviewer, publication transition and audit entry are recorded together. Return an archived record to draft before reviewing it again. Unpublishing from `/admin/catalog` removes the listing from public discovery.
