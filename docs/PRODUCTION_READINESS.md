# Production readiness

## Guest map live · 27 December 2026

The public guest site runs `2429ab8`. No new service, key or subscription is required. [OSM standard tiles](https://operations.osmfoundation.org/policies/tiles/) have no guaranteed capacity or uptime. Only request visible tiles on demand, keep the referrer and browser caching, and preserve attribution. On failure, keep the destination selector, address and external directions available. Reassess the tile provider before heavy use. Google Maps handles actual routes under its [Maps URLs](https://developers.google.com/maps/documentation/urls/get-started) interface. No internal route estimates are shown.

The [reviewed location data](../resources/map-locations.json) is derived from [OpenStreetMap contributors under ODbL](https://www.openstreetmap.org/copyright). Approximate pins do not identify entrances. Account release restrictions, physical-device testing and the owner-deferred recovery risk remain unchanged.

## C21 guest release on the LakbayLink domain · 27 December 2026

**Live for guest tourism and local trip planning.** Render confirmed `f5c9a58` on https://lakbaylink.ddnsfree.com. One existing free service, the dedicated Neon database and a Dynu hostname retain ₱0 mandatory monthly cost. The new domain uses Render TLS. Free hosting may sleep between visits. See [acceptance results](FINAL_ACCEPTANCE_REPORT.md).

**Account release remains blocked.** Keep browse mode and staff MFA. The previous Gmail rejection remains unresolved. No new delivery attempts were made. Require reliable verification, reset and vendor notifications before opening account features. Sunday collection, a fresh automatic daily cycle and physical Android testing are pending. The owner deferred backup and recovery, leaving a data loss risk.

## C21 public browsing release 180fea7

Public browsing is live on the existing Render Free service. Guest discovery and device-local trips work. Full account service is on hold. The owner deferred email remediation after Gmail rejected the authenticated sender. Do not enable tourist or business accounts on the strength of prior staging tests. Recheck verification, resend, reset, approval, rejection and revision messages with actual inbox evidence first.

The mandatory cost remains ₱0/month. No new resources or billing commitments. Render idle starts, delayed Actions jobs and limited free database capacity remain operational risks. No automatic schedule event has been confirmed. Physical Android follow-up and backup and recovery remain deferred. Without a verified recovery procedure, data loss could be permanent.

## C21 operator monitoring and email acceptance 8f3b312

Hold release. Mailjet reports Active and SPF/DKIM OK for lakbaylink.ddnsfree.com. Public DNS matched ownership, SPF, DKIM and monitoring-only DMARC. Gmail rejected all three tests before inbox delivery. Recipient DMARC results are unavailable. Restored the previous sender, previously observed in Spam. Weekly operator monitoring enabled with pending-only writes. Broader discovery remains a separate administrative process. Automatic timer, Android, performance and exact image verification remain open.

## C21 research retry checkpoint 24a39ba

Keep release restricted. Dynu is a candidate pending hostname allocation and Mailjet verification. Gmail placement and hosted approval delivery remain open. Automatic scheduling has no observed schedule event. Maintenance role cannot insert collection jobs or insert or update destinations. No permission expansion. Full Render image equivalence and remaining physical Android checks are pending.

## C21 Explore release e22921c

Hold public release. Runtime package versions and patched Expat match the local candidate but full image identity is unproven. Sender alignment, hosted inbox tests, autonomous maintenance, weekly collection and remaining physical checks are open. Explore still takes roughly four seconds on restricted staging. No new mandatory cost.

## C21 restricted runtime 24c3aba

Hold launch. Gmail placed all five review messages in Spam. The inspected message passed SPF and DKIM (bnc3.mailjet.com) but failed DMARC. Use an existing DNS-controlled sender domain and mailbox, authenticate on the staging Mailjet subaccount, merge SPF into one record, configure DKIM and retest alignment and placement. Hosted revision and rejection were received. The approval message was from local testing. Automatic schedule, weekly collection, hosted image assurance, performance and remaining device checks are outstanding. No new paid services.

## C21 restricted release 6399074

Restricted release 6399074 passed CI and hosted smoke checks. Mandatory cost remains ₱0 per month. The daily timer was enabled, but no schedule event appeared by 10:07 UTC for the 09:57 slot. Hosted dispatch 51930820424 passed. The 13 local image advisories, mail placement, weekly source readiness, physical Android checks and separate launch authorization remain open. The local Scout scan does not attest to the exact hosted image. Backup and recovery are owner-deferred.

## C21 maintenance and release evidence

The daily runner is enabled on a standard public-repository GitHub runner with a 12-minute timeout. The daily 09:57 UTC timer still needs independent event evidence. Weekly collection still needs source eligibility and retry validation. Docker Scout flagged 2 Critical and 33 High on Bookworm. The patched PHP 8.4 Apache Trixie build passed both Docker modes and reduced this to 2 Critical and 11 High with no listed fix. CVE-2026-151128 and CVE-2026-151129 affect Perl Module::Load. No direct application use found. A simulated Perl removal would also remove Apache. Keep the release gate closed. No public launch. Gmail inbox placement, sender-domain control, physical Android and final hosted release verification remain open. Backup and recovery are owner-deferred.

## C21 restricted admin rollout

Restricted staging runs 18b2794. The additive migration, CI, HTTP checks, catalog fingerprints (127 published, 27 draft, 2 archived) and admin browser checks passed. No public activation. Hosted scheduling remains inactive. Email placement and remaining security and operational gates still require evidence.

## C21 admin and public access candidate

No launch authorization. Public mode tested on loopback only. Retain the restricted service. Pending hosted rollout, scheduler evidence, isolated approval, authenticated sender domain and inbox placement, security review, performance and physical Android checks. Backup and recovery remain owner-deferred. No new paid services.

## C21 reviewer acceptance and analysis

No launch recommendation. Render 5c7dc09 served restricted traffic. Concurrent checks measured 11.4 seconds for login and 14.6 seconds for Explore versus 508 ms for health. These are individual observations. Investigate latency and retest. Hosted approval needs isolated data because the publisher marks approved records as real. Mail sender alignment, automation, independent security checks, recovery and physical-device testing remain open.

## C21 hosted account acceptance

Restricted staging runs 5581915. Email links work but Gmail placed verification, resend and reset in Spam. An authenticated sender domain remains unresolved. No public launch. Security, scheduling, hosted owner review, operations and physical Android gates remain open.

## C21 staging follow-up after 49f398b

Launch remains blocked. The staging sender is active but all three business samples landed in Spam. Domain authentication, hosted mail flows, security rollout, scheduling and final acceptance remain open.

### Earlier status

## C21 restricted staging, partial acceptance

The owner authorized Cris's workspace. The [restricted service](https://lakbaylink-staging-c21.onrender.com) runs Docker on Render Hobby in Singapore. The initial build used 7f43675. Before creation the dashboard showed 0/750 hours, 0/500 pipeline minutes and 0/5 GB bandwidth. The selected instance has 512 MB and 0.1 CPU at $0. No billing or paid resources were enabled. Post-deploy usage remains to be measured. This supersedes C20's shared workspace blocker. Production is still unauthorized.

Neon Free staging has its own project and non-owner runtime login. The initial database measured 11,403,264 bytes. Two 900 KB files per request could occupy roughly 3.34 MB after base64 and proof encryption, excluding PostgreSQL overhead. At 156 such pairs that is about 521 MB. Retained photo revisions can add more. Test actual growth, cleanup, backups and restart persistence before accepting real evidence.

Mailjet's primary account showed 12/6,000 monthly and 0/200 daily before setup. A dedicated subaccount authenticated. Its sender was still inactive on the last API check. The primary account screenshot does not validate the separate sender. No delivery claim. The staging mail driver remains array. Free scheduling, off-device recovery, private document persistence, Android checks and complete live role testing remain open.

## C20 staging decision

The owner authorized restricted Render Free staging only with isolated capacity and no billing. Read-only inventory found seven web services in My Workspace, including five IskoLink services. [Render pools 750 hours per workspace](https://render.com/docs/free). A separate service would still share that allowance. No dedicated quota or independent spend boundary was demonstrated. No service, database, DNS record, secret or mail configuration changed. Hosted HTTPS, access restrictions, login, delivery, persistence, backup and scheduling remain unverified.

Free instances sleep after 15 idle minutes and cannot attach persistent disks. Render Free Postgres expires after 30 days. [Render cron](https://render.com/docs/cronjobs) costs at least $1 per job per month. Keep approved media and encrypted evidence in PostgreSQL. Budget for backups and transfer separately. An isolated Neon Free project and Mailjet HTTPS API remain candidates under the limits below. Neither guarantees unattended scheduling. No new monthly cost was incurred. Production remains blocked.

## Business module release gate

The local [business acceptance results](FINAL_ACCEPTANCE_REPORT.md) supersede the earlier container test for this module. No new subscription, billing account or paid service was introduced.

Before collecting real evidence, verify a stable protected application key, independent backups, expiry in backups, staff access and daily execution of the fifth scheduled task. Test large uploads with the actual hosting limits and monitor PostgreSQL storage and transfer. Base64 and encryption increase storage use. Confirm how compromised keys, disputed authority, privacy requests and suspended owners will be handled. Check production MFA, verified sender delivery, real DNS and TLS, physical-device image readability and assisted navigation. The existing hosting and scheduler constraints below remain unresolved.

## Batch 8 review, 2026-12-26

Local regression passed. Production is blocked. No hosted resource was created or changed. No paid plan, payment method or new external dependency was added. The ₱0 target is conditional on isolation and quota enforcement.

| Service | Published terms | Release decision |
| --- | --- | --- |
| [Render Free](https://render.com/docs/free) | 750 instance hours per workspace each month, idle sleep after 15 minutes, ephemeral disk, no shell or one-off jobs. SMTP ports 25, 465 and 587 are blocked. Bandwidth or build overages can incur charges with billing enabled. | Render advises against production on Free. Treat this Blueprint as a staging candidate only. Do not share IskoLink capacity or rely on paid overages. Confirm the target workspace and spending controls before any staging action. |
| [Neon Free](https://neon.com/docs/introduction/plans) and [pricing](https://neon.com/pricing) | Per project, 100 CU-hours, 1 GB storage and 5 GB public transfer monthly. Instant restore history is limited to six hours or 1 GB of changes. | A continuous 0.25 CU load for 30 days consumes 180 CU-hours. Avoid keep-alives. Check actual plan, direct connection, backup capacity and remaining quotas before any write. |
| [Mailjet Free](https://www.mailjet.com/pricing/) | 6,000 messages monthly, 200 daily and 1,000 contacts. API access included. | Use the existing HTTPS transport. Verify a distinct sender and [SPF and DKIM](https://documentation.mailjet.com/hc/en-us/articles/360049641733-Authenticating-Domains-with-SPF-and-DKIM-A-Complete-Guide). No live message was sent. |
| [FreeDNS](https://freedns.afraid.org/signup/features/) and [Render custom domains](https://render.com/docs/custom-domains) | FreeDNS supports CNAME and TXT records and lists 20 free subdomains per owned domain. Render Hobby includes two custom domains with managed TLS. | Shared name availability and authority to publish all mail records remain unverified. An owned domain may have separate registration costs. Do not change any shared zone or pay for a domain. |

## Evidence and outstanding gates

- The [local acceptance report](FINAL_ACCEPTANCE_REPORT.md) describes product QA. The [runbook](DEPLOYMENT_GUIDE.md) covers release, monitoring, backups and rollback.
- The render.yaml syntax check passed. Docker Desktop started locally. The PHP 8.4 Apache image built from fe205a3 plus the C17 runtime changes and committed package locks. An internal Docker network isolated PostgreSQL 18 and Apache. Production migrations, base seed, configuration, route and view caching passed. Health, home, Explore and login returned 200. Admin redirected. Environment, Composer and research file probes returned 404. The image contained 34 WebP variants. The database contained zero destinations. The test used local non-TLS PostgreSQL and an array mailer. Hosted TLS, mail, cold start and memory use still need testing. No matching LakbayLink web service was confirmed from the available Render listing.
- A fresh PostgreSQL 18.6 loopback cluster ran migrations and synthetic seeds, then a custom-format dump and single-transaction restore into a separate empty database. The destination digest, 14 migrations, 53 tables, 52 foreign keys, two checks, 12 synthetic listings and zero real listings matched. The temporary cluster was stopped. This was not a backup of user or production data.
- The repository contains all nine reviewed subsets, 17 original photos from the audit and 34 WebP variants. The hosted catalog still needs reconciliation. Keep unrelated accounts and private records out of any transfer.
- An approved host, scheduled execution and durable backup location within the cost limit remain unresolved. No external scheduler was enabled. Obtain explicit authorization for any infrastructure change and separately for public activation. Batch 9 remains unexecuted.
