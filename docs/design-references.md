# LakbayLink — Design References & Research

> **Status:** Batch 0 (Design Research — Live Browser Inspection Completed)
> **Method:** Direct live inspection via webview browser (`https://land-book.com`, `https://www.awwwards.com`, `https://refero.design`) supplemented by indexed pattern research.

---

## 1. Land-book (`https://land-book.com/`)

### Directly Observed Patterns
- **Sticky Translucent Header & `/` Search Shortcut:** Centered pill search combobox (`Try SaaS dashboard` with `/` keycap badge) and clean left-aligned H1 + one-line subtitle.
- **Horizontally Scrollable Pill Filter Bar & 3-Column Grid:** Single-row category filter bar paired with `Filters` button and `Most Recent` sort dropdown; generous whitespace gutters between cards with quiet metadata underneath.
- **Featured Editorial Layouts Inspected:** *Saidwell* (deep forest-green + warm cream editorial serif/sans contrast), *RNGS* (stark typographic hierarchy with asymmetric inset cards), and *Inferencia* (warm off-white/stone editorial canvas with hairline-separated 3-column strip).

### Adopted for LakbayLink
- Use a calm, neutral surface canvas so Davao & Samal destination photography stands out naturally.
- Use asymmetrical editorial compositions for featured and curated collections rather than repetitive identical cards.

---

## 2. Awwwards (`https://www.awwwards.com/`)

### Inspected Travel & Tourism References
- **Hedwig: Curated Travel** (Honorable Mention): Refined visual language, structured typography, and magazine-style columns evoking thoughtful exploration.
- **Travel Next Level** (Site of the Day): Clean minimal framing where curated guides and rich photography drive the browsing journey.
- **Trawelt** (Site of the Day): Strong brand direction using structural grids and editorial whitespace.
- **Red Dot Tours** & **Journeys (by Domitur)**: Interactive regional maps and smooth micro-interactions connecting geography with storytelling.

### Adopted & Explicitly Rejected
- **Adopted:** Typography-led hierarchy, split-screen editorial + gallery pairings, interactive regional map connection, and purposeful transitions.
- **Rejected (per Anti-AI-Slop & Accessibility rules):** Scroll-jacking, oversized hero banners that delay search, autoplay video/audio, and custom cursors.

---

## 3. Refero (`https://refero.design/`, `/web-apps`, `/search?query=travel`)

### Directly Observed Product UI Patterns
- **AI Research Composer & Compound Search Bar:** Multi-line task/query input with scope toggles and an integrated hairline-divided scope selector.
- **Live Categorized Combobox Popover:** Typing dims the backdrop and shows categorized suggestion rows (`Semantic Search`, `Category`, `Website`) with square badges and an explicit keyboard navigation footer (`[↑] [↓] Navigate`, `[Enter] Select`).
- **Editorial Serif + Clean Sans Pairing:** High-contrast editorial serif H1 paired with geometric sans-serif UI controls.

---

## 4. Additional Curated Travel & Editorial References (Batch 0 Revision)

1. **Kudanil Explorer:** Warm stone/off-white canvas (`#F3EFEA`), refined deep slate display typography, asymmetric photo composition, and minimal top navigation with generous breathing room.
2. **Split-Screen Editorial Travel ("Discover the beauty of the world around"):** Warm linen panel paired with full-bleed scenic photography and a clean floating highlight card (*Hidden Gems*) without cluttered overlays.
3. **Boutique Hotels Search Bar ("Your Guide to the World's Best Boutique Hotels"):** Calm editorial serif heading paired with a structured, approachable tabbed search bar (`Country | City | Price Range | Explore Now`).
4. **Directions / Iceland Editorial Grid:** Asymmetric multi-proportion photo grid (tall vertical anchor paired with smaller contextual frames) and clean whitespace.
5. **LakbayLink Direction Reference:** Warm off-white canvas (`#F8F7F4`), clean `LakbayLink.` wordmark, `Discover · My trips` navigation, explicit `Exploring: Davao Region` location selector, single-row natural-language search bar with a restrained forest-green submit button, text-only category strip, *"A little inspiration"* asymmetric 2-column showcase, and *"Explore by experience"* 3-column curated strip.

### Adopted for LakbayLink
- **Discovery Composer:** Combines Refero's structured search combobox ergonomics with natural-language interpretation (EN/FIL/BIS) and inline editable preference chips.
- **Contextual Popovers & Bottom Sheets:** Desktop filter popovers and mobile bottom sheets keep primary screens uncluttered.
