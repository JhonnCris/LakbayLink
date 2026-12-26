# Research sources for Davao City and Samal

Use public establishment and tourism pages to confirm operating status and visitor access. Record facts, source URLs and dates. Do not copy page descriptions or assume permission to reuse photographs. Public application requests use PostgreSQL.

| Source | Decision | Storage and access |
| --- | --- | --- |
| [Wikidata](https://www.wikidata.org/wiki/Wikidata:Data_access) | First choice for discovery where coverage permits | Structured data is CC0. Keep entity IDs and retrieval dates. Linked articles and photos have separate rights. Use small, identified requests and respect [Wikimedia limits](https://www.mediawiki.org/wiki/Wikimedia_APIs/Rate_limits) and Retry-After. |
| [Wikimedia Commons](https://commons.wikimedia.org/wiki/Commons:Reusing_content_outside_Wikimedia) | Review individual files | Check the original file page, rights holder, license, attribution, edits and share-alike obligations before storage or redistribution. Keep candidates in the media manifest until cleared. |
| [Overpass](https://dev.overpass-api.de/overpass-doc/en/preface/commons.html) | Defer catalog imports | Public service guidance is below about 10,000 requests and 1 GB per day, with no reserved capacity. [OSM attribution and ODbL](https://www.openstreetmap.org/copyright) apply. Keep extracts separate until derivative database sharing obligations have been assessed. |

## Wikidata discovery

Set `WIKIDATA_RESEARCH_ENABLED=true` for the command process only. Run `php artisan lakbay:discover-research davao-city culture --no-interaction` with either supported city slug and a catalog category. No API key or subscription is required. The command prints leads for review. It cannot write to the catalog. Treat the entity ID as a discovery reference and any name match as provisional.

The query checks direct administrative membership in [Davao City](https://www.wikidata.org/wiki/Q1473) or [Samal](https://www.wikidata.org/wiki/Q1020674). It samples one type per category (museum, hotel, café, restaurant, beach, waterfall, park or hostel). Missing labels, indirect city relationships and other types can leave gaps. Zero results do not establish absence.

The command limits a request to 50 rows and 256 KiB. It disables redirects, enforces a ten-second cooldown and retries once for 429 or 503 without Retry-After. A Retry-After response defers work. Recheck [provider guidance](https://www.wikidata.org/wiki/Wikidata:SPARQL_query_service) before larger runs.

On 2026-12-26 the live Davao City museum query returned zero. The parks query returned one entity, [People's Park](https://www.wikidata.org/wiki/Q16966803). The initial match missed the Davao suffix. The corrected query matched local ID 14. Counted once. No API leads published.

All 16 city/type combinations completed. Davao City also returned [The Apo View Hotel](https://www.wikidata.org/wiki/Q48791603) under a shorter name, matched manually, and [Epol Falls](https://www.wikidata.org/wiki/Q5383798), held for current access and operating evidence. All other queries, including Samal, returned zero. Across the 16 distinct queries there were three raw entities, three unique, two existing matches, one unresolved, zero newly verified and zero published from Wikidata.
