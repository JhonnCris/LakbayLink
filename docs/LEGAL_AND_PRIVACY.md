# LakbayLink — Legal, Privacy & Policy Drafts

## Business information and retention

The applicant provides a private contact and a redacted permit or authorization letter. Request only the establishment name, authorized person's name and evidence of authority. Avoid collecting unrelated identification, bank details and financial records. Owners authorize display of submitted photographs before review. Only approved business information, contacts and authorized listing photographs are public.

Proof is encrypted using the application key. Access is restricted to other administrators and recorded in the audit history. Terminal decisions and account deletion clear active proof. Access ends at 30 days for undecided requests. Daily cleanup removes expired evidence and unpublished images. An operator must run the scheduler. Backup copies require a separate expiry and access policy before launch. Approved listing information can remain after account deletion. Account deletion clears uploaded images, private contact, proposal content and feedback, and revokes management rights. Non-document audit metadata including actor references, timestamps, network information and decision reasons may remain. Keep identifiers out of free-text decisions.

Retention durations and privacy wording require operational review before real documents are collected. No SMS, payment or paid verification provider is involved.

> [!IMPORTANT]
> These are **working drafts** for an individually operated Philippine tourism information platform. Confirm legal operator name, support email, and governing jurisdiction before public launch. Do not treat drafts as formal legal advice.

## 1. Privacy Policy (Draft)
- **Data Collected:** Only account credentials (name, email, hashed password), saved destinations, user-created itineraries/notes, and transient session data. Browsing, search, and recommendations require **zero personal data**.
- **Privacy-Conscious First-Party Analytics:** To understand tourism demand and catalog gaps, LakbayLink records aggregate first-party page views, device/browser categories, and sanitized search demand using an HMAC-hashed anonymous cookie (`ll_vid`, `HttpOnly`, `SameSite=Lax`). **Raw IP addresses, passwords, MFA codes, private trip notes, and personal emails/phone numbers in search queries are never stored.** Bot traffic and admin pages are excluded. Raw analytics events are automatically pruned after **90 days**.
- **No Hidden Profiling:** Current explicit search intent always overrides historical data; no sensitive personal traits are inferred.
- **Sharing:** Trips are **private by default**. Opt-in share links are unindexed (`noindex, nofollow`) and revocable immediately.
- **Deletion & Retention:** Users can permanently delete their account and associated private trips under `/account`. Immutable admin audit logs are retained strictly for security accountability.
- **Operator Contact:** *[Owner confirmation required: Operator Name · support@yourdomain.example]*

## 2. Terms of Use (Draft)
- LakbayLink is an informational discovery and trip-planning tool. It does **not** process bookings, payments, or transport reservations.
- Users must verify current prices, operating hours, ferry schedules, and safety advisories directly with official establishments or local tourism offices.

## 3. Destination Information & Pricing Disclaimers
- **Estimated Pricing:** Displayed PHP ranges reflect recorded estimates with explicit units (`per person`, `per night`, `entrance fee`, `per group`). They are **not** confirmed booking quotes.
- **Unknown Information:** Unconfirmed amenities, accessibility features, or dietary options are labeled explicitly as *unconfirmed* rather than assumed available or unavailable.
- **Recommendation Limitations:** Weighted content-based suggestions are deterministic and explainable; they reflect available catalog evidence and are **not** paid endorsements or guaranteed personal satisfaction.
- **Source Attribution & Media Licensing:** Every verified record retains source URL provenance and retrieval dates; illustrative photography used during development is explicitly labeled and never represents named establishments.
