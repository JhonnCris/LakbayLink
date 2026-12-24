# LakbayLink handoff for Antigrav, Codex and other agents

**Owner pause. Do not resume FreeDNS automatically, contact support, create accounts or deploy.** Obtain explicit owner authorization before contacting FreeDNS support or opening any additional external account. Do not purchase services or reset shared credentials.

## Resume sequence

1. Read [AGENTS.md](../AGENTS.md), [PROGRESS_CHECKPOINT.md](../PROGRESS_CHECKPOINT.md) and this handoff.
2. Inspect `git status -sb`, `git log -5 --oneline`, staged and unstaged diffs. Identify unfinished work before editing. At checkpoint creation, local Boost setup affected AGENTS.md, CLAUDE.md, composer.json and composer.lock. Untracked tooling included .agents/, .claude/, .mcp.json, .serena/ and boost.json. Only the reading instruction in AGENTS.md belongs to this documentation commit. Preserve local changes. Local mail settings remain in log mode with SMTP prepared. Never print or commit secrets.
3. Review commit `1d467b0a09b101d54d1e38757d38ab142588de45`, especially `app/Mail/MailjetTransport.php`, `app/Providers/AppServiceProvider.php`, `app/Domains/TripPlanning/AuthController.php`, `config/mail.php`, `render.yaml` and `tests/Feature/MailjetTest.php`. Continue from the verified baseline. Preserve architecture, authentication, recommendation engine, UI, database records and owner-approved requirements. Do not reinitialize Neon, publish drafts or repeat completed work and full suites without cause.
4. When the owner resumes work, present a recommended email approach before modifying external services. Update the shared checkpoint after every significant implementation batch.

## Approved Brand Identity & UI Refinement State

- **Approved Visual Direction:** **Immersive Cartographic Editorial Design** (Concept D brand identity selected by owner).
- **Approved Palette:** Deep evergreen `#17372C`, Forest green `#234E3E` (primary interactive), Terracotta `#B97550` (sparingly for decorative pathways, cartographic accents, gallery indicators), Muted sage `#A8B8A5`, Warm ivory `#F7F5EF`.
- **Owner Logo Status:** Extracted Concept D logo & compact mark from owner-approved board into `public/brand-assets/` (`lakbaylink-logo.png`, `lakbaylink-logo-white.png`, `lakbaylink-mark.png`, `lakbaylink-mark.svg`, `icon-192.png`, `icon-512.png`), `public/favicon.png`, `public/favicon.ico`, and `public/manifest.webmanifest`. Integrated across public header/footer, auth pages, and admin sidebar via `<x-brand-logo />`.
- **Completed Batches E–I (Sections 9–25):** Removed development/prototype/sample wording from tourist-facing views and `lang/{en,fil,ceb}/lakbay.php`; added structured 4-column footer + 6 informational pages (`/about`, `/how-recommendations-work`, `/information-verification`, `/privacy`, `/terms`, `/report-issue`); isolated `is_sample_data = true` in `Destination::scopePublished()` outside automated tests; added branded image-unavailable fallback (`<x-image-gallery />`, `Destination::primary_image`); refined destination result cards with compact inline `ph-check-circle` recommendation indicators. Verified via dual-engine PHPUnit (`70/70`, `440` assertions each) and Playwright (`32/32` viewports, `0` overflow). Owner visual inspection and manual approval of the **67** real `draft` candidates in `/admin/queue` remain pending.

## Email decision and evidence

IskoLink’s Mailjet and DNS configuration remains untouched. ClouDNS rejected `lakbaylink.abrdns.com` because IskoLink occupies its only free zone. FreeDNS rejected SPF for `lakbaylink.8bit.ca` because the shared parent restricts SPF to its owner. Neither is a verified LakbayLink sender domain. The owner suspended FreeDNS pending alternatives.

Evaluate an individually verified Mailjet address first, checking whether sender authentication and alignment can be demonstrated. Compare free DNS providers allowing ownership TXT, SPF, nested DKIM and DMARC records, independent ClouDNS only if account policies permit it, and other reliable free transactional services supporting Render over HTTPS. Prioritize simplicity, authenticated delivery and zero mandatory recurring cost.

Render Free blocks SMTP port 587. Keep the implemented Mailjet HTTPS mailer unless a different approach is approved. Reported Mailjet Free caps are 6,000 emails monthly and 200 daily across the account, including IskoLink if shared. LakbayLink records accepted notification submissions and failures. Utilization estimates exclude other apps. Account totals, remaining quota and delivery are unavailable locally.

## Render and verification gates

- Owner entered `APP_KEY`, `APP_URL` and `DB_URL`. Preserve the draft. Pending fields are `MAIL_USERNAME`, `MAIL_PASSWORD` and `MAIL_FROM_ADDRESS`. Transfer credentials securely only after selecting the provider and verifying the sender. Never put actual values in shared documentation.
- Before submission, verify the draft reflects the current Blueprint (`MAIL_MAILER=mailjet`, display name LakbayLink), resolve credentials and sender verification, and test live delivery to an authorized isolated inbox. SPF, DKIM, DMARC alignment, SMTP authentication, live API acceptance and inbox placement are unverified. The successful STARTTLS handshake established transport encryption only.
- **Leave the Blueprint unsubmitted until readiness requirements are met and the owner explicitly authorizes deployment.** After authorized deployment, check registration, resend, recovery, sender headers, HTTPS link host, invalid and expired links, and hosted smoke checks before public activation.
