# LakbayLink — Trip Planning & Budget Intelligence

> **Module:** `app/Domains/TripPlanning/`
Guest drafts stay in `lakbay_guest_trips_v1` until a signed-in traveler chooses a specific trip to save. Sign-in alone sends no draft. The server checks existing titles inside a transaction and locks the account row on PostgreSQL. An interrupted request leaves the draft on the device. Check the account list before retrying if the response was lost.

---

## 1. Architecture & Privacy Model
- **Zero-Registration Discovery:** Guests can browse, search, compare, and bookmark destinations locally (`localStorage` key `lakbay_saved_slugs`) without creating an account.
- **Minimal Tourist Auth (`AuthController`):** Register, sign in/out, account settings, and cascading account deletion with password confirmation.
- **Saved Places (`SavedDestinationController`):** Duplicate-safe PostgreSQL/DB persistence with `/api/saved/{slug}/toggle` and `/api/saved/merge` for safe guest-to-account merging (excluding unpublished records).
- **Server-Side Authorization (`TripController`):** Strict `user_id === auth()->id()` ownership enforcement on every trip, day, activity, share, and print endpoint (`403 Forbidden` for unauthorized users).
- **Private-by-Default Sharing:** `visibility = 'private'` by default. Opt-in `link_only` sharing uses 48-character random unguessable tokens, `X-Robots-Tag: noindex, nofollow`, optional budget/notes toggles (both off by default), and instant revocation.

## 2. Exact Integer-Centavo Budget Engine (`TripBudgetCalculator`)
All monetary totals are computed using integer minor units (**PHP centavos**) to eliminate floating-point rounding drift:
- `per_person` / `entrance_fee` / `day_tour` / `per_activity`: `unit_rate × travelers_count` (marked `incomplete` if traveler count is unset).
- `per_night`: `unit_rate × rooms_count × nights_count` (marked `incomplete` if rooms or nights are unset).
- `per_group` / `per_cottage` / flat custom expense: `unit_rate × unit_quantity` (**never multiplied by travelers**).
- `user_override`: exact manually overridden total preserved verbatim.
- Unknown or incomplete costs mark the summary as a **partial estimate** with explicit warnings.
