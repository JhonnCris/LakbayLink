# LakbayLink — Administration Portal & RBAC

## Establishment review

Registration, claims and publication are free. Search by name or email in **Businesses**, then filter the paginated submission list by type and state. Owner accounts and listings use the same search. Review the current catalog, pending duplicates and source evidence before deciding. Compare the permit or authorization letter to the exact branch and independently confirm authority using an established public channel. Do not rely on a newly submitted phone number alone.

| Action | Guest | Tourist | Verified business owner | Verifier | Administrator |
| --- | --- | --- | --- | --- | --- |
| Browse public listings | Yes | Yes | Yes | Yes | Yes |
| Add business access to own account | Register first | Verify email | Already enrolled | Via own account | Via own account |
| Submit a new listing or claim | No | No | Yes | Only with owner role | Only with owner role |
| Propose changes | No | No | Assigned active listings | No staff override | No self-review |
| Access proof and decide claims | No | No | No | No | Other applicants only |
| Control managed listings and owner access | No | No | No | No | Other accounts only |

Approve only after checking current operation, branch location, duplicates, price basis, schedule, photo rights and the applicant’s authority. Rejection closes the request. Request revisions to return the details for correction. Resubmission creates another record and requires fresh proof for registration or claims. Approval of an existing claim keeps the published information unchanged.

For conflicting claims, investigate each applicant and reject invalid claims or return them for corrections. Resolve other pending claims before approving one. A transfer from an incumbent also requires explicit confirmation. It removes previous management access and expires pending edits in the same transaction. Use the ordinary duplicate queue for existing catalog pairs. If a hidden draft matches a new business, reconcile the draft before making it claimable. Never disclose unpublished draft details to unverified users.

Account suspension freezes business management only. Listing suspension freezes management of that listing. Use Archive listing to remove it from public discovery. Revocation terminates the assignment. Keep the decision reason free of document numbers. Only restore access after verifying account control. Password recovery never restores suspended privileges. Review ownership events in the audit history.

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
