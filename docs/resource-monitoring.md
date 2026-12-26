# LakbayLink — Free-Tier Resource Monitoring Documentation

## 1. Purpose
Tracks LakbayLink's **₱0/month target operating stack** using honest measurement classifications (`live_provider`, `direct_measured`, `app_tracked`, `estimated`, `manual`, `unavailable`) without scraping provider dashboards or fabricating billable usage.

## 2. Monitored Services & Provisional Free-Tier Limits
| Service | Provisional Limit | Measurement Source | Notes |
|---|---|---|---|
| **Render Web Service** | 750 instance hrs/mo, 512 MB RAM | `unavailable` (link to dashboard) | Sleeps after 15 min idle; no free background workers |
| **Neon PostgreSQL (Project: `gentle-scene-12341909`)** | **1 GB storage**, **100 CU-hrs/mo**, **5 GB/mo egress** | `direct_measured` (`pg_database_size()`) / `unavailable` (CU-hrs & egress) | Scales to zero after 5 min idle; no artificial keep-alive traffic |
| **[Mailjet Free](https://www.mailjet.com/pricing/)** | 6,000/mo · 200/day | `app_tracked` (`email_sent` events) | Shared account limits including any IskoLink usage |
| **GitHub Repository & CI** | 2,000 Actions min/mo | `unavailable` (link to Actions tab) | Unlimited on public repos |
| **LakbayLink App** | 50 MB log threshold | `direct_measured` (`storage/logs`) | Also tracks failed jobs, review queue, stale records |

## 3. Configurable Warning Thresholds
- `< 70%`: Normal
- `70% – <85%`: Approaching limit
- `85% – <95%`: High usage
- `95% – <100%`: Critical
- `≥ 100%`: Limit reached

Administrators can update plans, allowances, monthly cost estimates, and notes at `/admin/resources` (all changes audited in `audit_logs`). Scheduled daily snapshots run via `php artisan lakbay:snapshot-resources`.

Mailjet counts show recorded LakbayLink account notification submissions accepted over HTTPS or Mailjet SMTP. Failed attempts are recorded separately. Log and array mailers are excluded. No recipient, token or body is stored in analytics. Percentages estimate the app’s share of plan caps using local calendar boundaries. Account totals, remaining quota, delivery and inbox placement are unavailable here. Check Mailjet for account usage before sending a batch.
