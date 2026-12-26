# LakbayLink deployment and recovery

## C21 guest release on the LakbayLink domain · 27 December 2026

The existing Render Free Docker service serves https://lakbaylink.ddnsfree.com. Staff use /login with MFA. Dynu points the dedicated hostname at Render with an A record. Mail TXT records stayed unchanged. Keep `LAKBAY_ACCESS=browse`, production mode, debug disabled, HTTPS and /_health. Set `APP_URL` to the canonical origin on any new configuration. The container maps the historical Render URL to this origin in public modes. Only the old homepage redirects so existing device-local trips remain accessible via the original /my-trips.

Deploy a CI-approved commit on the existing service, verify TLS and health, then compare deployed WebP hashes to the reviewed manifest before attaching new photos. The current manifest is already applied. Avoid rollback to a build missing the new assets. Retain the same database, key and session settings. Check guest discovery, /robots.txt, /sitemap.xml, staff MFA and Operations after deploy. No backup or recovery infrastructure was introduced.

## C21 public browsing release 180fea7

The active service is https://lakbaylink-staging-c21.onrender.com in Cris's workspace. Keep the current origin for `APP_URL` and canonical URLs. Render uses the Git-backed Docker build and manual deployment. Check the exact main revision and CI before deploying. Keep production mode, debugging off, PostgreSQL verify-full and `LAKBAY_ACCESS=browse`. The entrypoint unsets the staging password for Apache in this mode. Leave the secret in Render so `restricted` can be restored. Do not use `public` while email remains blocked.

After a deploy, compare Events and startup fingerprints with the clean build. Check `/_health`, then load Explore and use its filters from an anonymous session. Verify a hidden listing returns 404, registration returns 503, staff need MFA and the sitemap contains only public pages. If a critical control fails, set `LAKBAY_ACCESS=restricted`, choose Save and deploy, then confirm the root requires Basic authentication. Keep the database intact. Older deployment notes follow.

## C21 restricted runtime 24c3aba

Keep HOME=/var/www for Apache workers. On 27f4158 libpq attempted certificate lookup under inaccessible /root and returned SQLSTATE 08006. Preserve verify-full. After every deployment verify anonymous root 401, health 200, gated login and Explore 200, then an MFA session. Health alone missed the database outage. Use 24c3aba as the corrected baseline.

## C21 admin and public access candidate

Keep LAKBAY_ACCESS=restricted (default) and STAGING_PASSWORD on staging. Apply the additive users.suspended_at migration before the new image. On code rollback retain the column and protect any suspended accounts. Only after separate authorization on a production service set LAKBAY_ACCESS=public, remove STAGING_PASSWORD and configure HTTPS APP_URL to the actual origin. Keep APP_ENV=production and APP_DEBUG=false. Test with a clean browser, check private redirects, draft 404, canonical URLs and sitemap. No production hostname reserved.

## C21 active staging

Use only Cris's workspace and lakbaylink-staging-c21 in Singapore. The existing public Git connection uses main, Docker, manual deployment and /_health. Verify the live revision before making changes. Apache requires user review and STAGING_PASSWORD for pages and assets. The health alias checks Apache only. Test /up and /explore separately through the gate. Never roll back to a pre-gate Dockerfile.

Local .env.c21.render contains the generated runtime settings, .env.c21.local the staging database owner connection and .env.c21.mail the dedicated sender credentials. All three are Git-ignored. Never print or commit them. Do not upload the owner connection or test recipient to Render. Preserve APP_KEY. The runtime uses DB_SSLMODE=verify-full, encrypted secure database sessions, database cache and synchronous queues. Render uses the verified staging Mailjet sender. The original local runtime file still specifies array. Restore the dedicated delivery settings separately. Gmail placed the test messages in Spam.

The Windows user-protected backup under %LOCALAPPDATA%/LakbayLink/c21-20261226134225 contains catalog.dpapi and runtime.dpapi. Decrypt using ProtectedData.Unprotect with CurrentUser on the same Windows profile. Pipe the custom archive into pg_restore -e --no-owner --no-acl against a new isolated database only. Recreate runtime grants separately. Compare digests before switching. This local backup depends on the Windows profile. No off-device or automatic backup yet.

### External maintenance

GitHub Actions runs maintenance.yml at 09:57 UTC daily on main. The staging-maintenance environment permits only that branch. Environment secrets MAINTENANCE_HOST and MAINTENANCE_PASSWORD are for lakbay_maintenance only. Never substitute the owner, application password or application key. Keep DB_SSLMODE=verify-full and the isolated scheduler cache tables. The GitHub job uses a temporary application key and no outbound mail. The repository variable LAKBAY_MAINTENANCE must equal enabled. Set it to disabled to pause. Check Actions and admin Operations for each task. Replay through Run workflow on main after failures. An already completed task is skipped. A dispatch does not prove cron timing.

Run `php artisan lakbay:maintenance` once daily in UTC from a trusted CLI runner with a job timeout shorter than the 30-minute lock. Use this instead of running the native schedule alongside it. The four daily tasks check stale listings, prune analytics, snapshot resources and expire evidence. Use the same database for cache and application writes. Completion keys last 48 hours. Clearing cache removes replay protection. Retry failed jobs the same UTC day and review missed runs manually.

The workflow passes `--include-collection`. On Sundays UTC the maintenance command invokes `lakbay:collect-sources --existing-only --resume-today`. This selects active official websites and requires a published name match, matching source and listing hosts, an HTTPS evidence URL and substantive evidence. It skips completed sources started the same UTC day unless the source changed. Check the source job counts as well as the Actions result. A manual dispatch cannot prove automatic execution.

On staging the scheduler reads matching catalog columns and can record jobs, observations, pending proposals and audit events. Keep review and decision columns out of its insert and update grants. PostgreSQL supplies pending defaults. Never grant destination creation, publication or ownership changes to this role. Run broader discovery separately with administrative review. To pause only weekly monitoring, remove the collection flag while retaining daily maintenance.

The dedicated Dynu domain has verified Mailjet ownership, SPF and DKIM with monitoring-only DMARC. Gmail rejected three tests with SMTP 550 5.7.1. The prior staging sender was restored. Confirm Mailjet deliverability remediation before changing the sender again. Never enable dynamic IP updates for this mail-only zone.

## C20 restricted staging only

1. Stop in the shared My Workspace. Confirm a separate authorized free workspace, quota, no billing and an isolated database before provisioning. Never use the current production Blueprint unchanged for staging.
2. Require a fail-closed access gate before the first deployment, including static assets and private routes. Permit only a minimal health response. Disable automatic deploys. Test denial anonymously over HTTPS before adding fixtures. An obscure URL is insufficient.
3. Use dedicated secret variables, a stable application key, verified database TLS and synthetic records. Test authentication and MFA, private upload access, approval, expiry, restart persistence, and mail to an authorized test inbox. Check logs for leaked links or document data.
4. Verify all five tasks with an isolated free scheduler and missed-run alerts. Restore an encrypted backup into a separate empty database and check catalog digests and evidence expiry. If a gate fails, restrict access, stop the staging service and preserve its data for review. Public launch requires separate approval.

## Business module preflight

Verify the business migration on an isolated target copy. Check for preexisting business_owner roles or tourism-services categories before applying it. Compare all catalog status digests before and after. Verify five scheduled commands, including daily `php artisan lakbay:expire-business-evidence`. Check the last successful cleanup and alert on missed runs. Role seeding alone does not create ownership.

Keep the encryption key available to all instances and protected separately from PostgreSQL backups. Never export business_requests in public research files. Limit access to backup archives containing proof and enforce a documented retention schedule. Test a redacted fixture from upload to deletion, including transfer, pending changes and restored backups. Never submit real documents during a smoke test. Once owner records exist, roll forward with a compatible fix instead of dropping the module tables.

## Release gate

Local preparation only. Check [production readiness](PRODUCTION_READINESS.md) and obtain explicit authorization before changing hosted resources, DNS, mail or data. Keep the monthly mandatory cost at ₱0. Do not reuse IskoLink secrets, service hours, database roles or DNS records. Stop if account ownership, resource identity, spending limits or rollback access are unclear.

The older staging record listed 67 Neon drafts, 13 migrations and 10.38 MB, with TLS 1.3. This is historical evidence only. Inventory the actual target before planning a transfer. Preserve any changes made there since the snapshot.

## Image and environment

1. Use a reviewed release commit in a clean checkout. Compare its Composer lock, media manifest and catalog files with the approved versions. The current working copy has local changes. Never copy the development environment into the image.
2. Run `docker build --pull -t lakbaylink:review .` in an isolated Docker engine. Confirm Apache configuration, PHP platform requirements, public assets, readable research manifests and writable storage. Inspect the image for accidental secrets before supplying any runtime values. Test with a disposable database, a generated test key and an array mailer, binding host access to loopback. Check `/up`, a database-backed page, session persistence, correct URLs, 404 handling and static assets.
3. The [Blueprint](../render.yaml) uses Singapore, manual deployment and port 10000. Keep auto-deploy off. Use a dedicated HTTPS hostname, production mode, debug off, stderr logs, database sessions and cache, encrypted secure cookies, and synchronous jobs. Expose the app only behind a trusted ingress that replaces forwarded headers. Do not serve the repository root.
4. Supply `APP_KEY`, `APP_URL`, `DB_URL`, `MAIL_USERNAME`, `MAIL_PASSWORD` and `MAIL_FROM_ADDRESS` through protected runtime settings. Keep the key stable across releases and escrow it separately from backups. Use the Neon DNS hostname, verify-full TLS and a valid CA bundle. Reject connection URL options that override validation. Use a restricted runtime role and separate direct migration credentials.

## Authorized database release

Run administrative commands from a controlled release environment with the same code, private environment injection and no local configuration cache. Render Free has no interactive shell. Never run the development setup script against a hosted database.

1. Verify database, role, schema, encrypted connection and migration state. Compare destination slugs and IDs against the [local snapshot](../research/exports/catalog_snapshot.json). Resolve ID and slug collisions before writing. Take a pre-change backup and prove it restores separately.
2. Check `php artisan migrate:status` and `php artisan migrate --pretend --force`. Review lock time, data compatibility and rollback for each pending migration. Apply `php artisan migrate --force` only on the approved target. Use `php artisan db:seed --class=DatabaseSeeder --force` only for missing base taxonomy after confirming production mode and reviewing existing roles.
3. Rehearse on an isolated copy of the target. Reconcile historical drafts and aliases before using reviewed subsets 01–09. Never replay the full master or replace the database with a development dump. For each reconciled file follow [the importer instructions](../research/schema/README.md), keep preview and completed reports separate, and stop on unexpected matches, changes to published entries or invalid rows. Repeat previews to confirm idempotency. Retain the museum split and Pearl Farm dispute. Check publication counts and field-level evidence against [the catalog report](REAL_DESTINATION_CATALOG_REPORT.md). Check original media rights and variant paths. Require zero sample destinations. Do not transfer private accounts, sessions or logs from development.
4. Provision the dedicated owner with `php artisan lakbay:create-admin <owner-email>` using the hidden password prompt. Verify the address belongs to the owner first. Enroll TOTP at `/admin/security`, save recovery codes offline and check that tourist accounts cannot enter administration.

## DNS and email

Confirm control over the chosen FreeDNS name. Use the exact verification and CNAME targets provided by the host, wait for DNS and certificate issuance, then verify HTTPS redirects, canonical URLs and secure cookies. Use a separately controlled mail domain or subdomain where DNS records would conflict with a CNAME. Keep old records and TTLs for rollback. Use a dedicated Mailjet key and verified sender. Keep `MAIL_MAILER=mailjet` for HTTPS delivery.

Publish Mailjet’s ownership TXT and DKIM records exactly as issued. Use one SPF record (`v=spf1 include:spf.mailjet.com ~all` for Mailjet alone) and start with `v=DMARC1; p=none; adkim=s; aspf=s` at _dmarc. Confirm public DNS and Mailjet authentication before sending.

For local SMTP only, use MAIL_MAILER=smtp, MAIL_SCHEME=smtp, MAIL_HOST=in-v3.mailjet.com and MAIL_PORT=587 with the same sender and credentials. Leave MAIL_URL unset. Symfony requires STARTTLS for this host.

After deployment, use an isolated inbox to check registration, resend and recovery. Confirm the HTTPS host, signed links, sender, inbox placement and SPF, DKIM and DMARC results in received headers. Provider acceptance alone does not verify delivery.

## Scheduling and alerts

The five entries in `routes/console.php` require an authorized reliable runner. A sleeping web instance cannot guarantee execution. Use the same release, protected credentials and shared database cache. Check `php artisan schedule:list` and run `php artisan schedule:run` every minute only on an approved scheduler. No scheduler was provisioned. Avoid artificial traffic to keep services awake. Sync queues execute in the request and need no separate worker.

Record the last successful stale check, analytics prune, resource snapshot, evidence expiry and weekly source collection. Check job rows even when a scheduler invocation succeeds. Collection now exits nonzero on feed failure. Review source scope, format and limits before retrying. Only reviewed data may be published. Watch error rates, database storage, CU-hours, transfer, mail caps and gaps in run history. Keep logs free of request bodies, signed URLs and secrets. A passing `/up` alone does not prove database or mail health.

## Backup and rollback

Use PostgreSQL 18 clients and separate protected libpq service profiles for source and isolated restore. Keep passwords out of command arguments. Use encrypted storage outside the web container with owner-only access. Before releases and on a daily schedule, create a uniquely named archive with `pg_dump -Fc --no-owner --no-privileges --file=<archive> service=lakbaylink_source`. Check its digest and `pg_restore --list <archive>`. Keep an access-controlled record of role grants and release and media versions separately.

Restore into an empty isolated database with `pg_restore --exit-on-error --single-transaction --no-owner --no-privileges --dbname=service=lakbaylink_restore <archive>`. Verify migrations, foreign keys, constraints, representative row digests, account access, catalog counts and media. Disable outbound mail and collection during tests. Test recovery after schema changes and periodically. The local synthetic rehearsal proves the mechanics only. Hosted execution, retention, storage capacity and recovery time remain unverified.

On migration error, failed health checks, authorization regression or unexpected catalog changes, suspend writes and scheduling. Preserve failure evidence and back up new writes. Revert to the previous image if schema compatible. Otherwise rehearse a forward correction or restore separately and reconcile changes before an authorized cutover. Never reset or blindly roll back a populated database. Restore prior DNS records if needed. Run [Batch 9](finalization/04_ACCEPTANCE.md) again before reopening.
