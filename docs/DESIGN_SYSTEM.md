# LakbayLink — Design System (Concept D Foundation)

> **Status:** Batch 1 — Conditionally Approved Foundation (`Concept D — Contemporary Editorial Discovery`)
> **Implementation:** `resources/css/app.css` (Tailwind v4 `@theme` tokens) + `resources/views/components/`

---

## 1. Semantic Color Tokens

| Token | Value | Role & Contrast |
|---|---|---|
| `--color-canvas` | `#F8F7F4` | Warm alabaster page background |
| `--color-surface` | `#FFFFFF` | Elevated surfaces, search shell, popovers |
| `--color-surface-warm` | `#EFECE6` | Soft secondary tint & soft preference chips |
| `--color-ink` | `#1C2420` | Primary text (>13:1 on canvas) |
| `--color-ink-muted` | `#525C56` | Secondary text & labels (>6.2:1 on canvas) |
| `--color-border-subtle` | `#E2DFD7` | Hairline dividers & container borders |
| `--color-border-strong` | `#C9C4B8` | Active input borders & explicit chips |
| `--color-forest` | `#245340` | Primary brand accent (>8.5:1 with white) |
| `--color-forest-hover` | `#1A3E30` | Hover state for primary actions |
| `--color-forest-soft` | `#E6EFEA` | Suggested refinement tint |
| `--color-forest-soft-ink` | `#1B4232` | Text on `--color-forest-soft` |

## 2. Typography
- **Display Serif:** `Newsreader` (fallback: `Georgia, Cambria, serif`) — headings and destination titles.
- **Interface Sans:** `Plus Jakarta Sans` (fallback: `Instrument Sans, system-ui, sans-serif`) — body, navigation, controls, and metadata.

## 3. Iconography & Motion
- **Icons:** Authentic **Phosphor Icons** (`@phosphor-icons/web/regular` & `/fill`) bundled locally via Vite. No emojis or custom AI icons.
- **Focus & Reduced Motion:** `2px solid var(--color-forest)` `:focus-visible` outlines on all interactive controls; `prefers-reduced-motion: reduce` disables transitions and animations globally.

## 4. Component Library Inventory (Batch 1)
- `resources/views/layouts/app.blade.php` — Semantic layout, skip link, compact responsive header, disclosure footer.
- `resources/views/components/discovery-composer.blade.php` — Search shell + progressively revealed natural suggestions + **1-decision-at-a-time guided discovery** (max 3 steps, category-adapted budget units, back/skip/auto-advance, adaptive mobile bottom sheet).
