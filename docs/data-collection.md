# LakbayLink — Data Collection & SSRF Security Policy

## 1. Permitted Source Registry
Collection requires an authorized, active source with a feed URL in `/admin/sources`. Evidence-only entries have no feed URL and are skipped. New candidates enter review with unconfirmed operating status. See [verification](information-verification.md) before approving changes. Unauthorized scraping of Google Maps, social media, paywalled sites or CAPTCHA-gated resources is prohibited.

## 2. External Request Security (`SafeUrlValidator`)
- Only `http` and `https` schemes are permitted.
- Loopback (`127.0.0.1`, `::1`, `localhost`), RFC1918 private networks (`10.x`, `172.16.x`, `192.168.x`), link-local (`169.254.x.x`), and cloud metadata hosts (`metadata.google.internal`) are rejected before any request is issued.
- Externally collected content is treated as untrusted and never executed or auto-published.
