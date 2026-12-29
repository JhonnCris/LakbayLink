# LakbayLink

Planning a day in Davao City or Samal? Search in English, Filipino or Cebuano, compare places and build an itinerary one stop at a time.

[Try planning a day trip](https://jhonncrislerlazar.onrender.com/work/lakbaylink/) · [Architecture guide](docs/ARCHITECTURE.md)

## Where does a draft go?

Your draft stays in the browser until you sign in and save it. The [trip controller](app/Domains/TripPlanning/TripController.php) merges the stops inside a database transaction. It locks the user record so two saves for one traveler run in sequence.

See how places are ranked in the [recommendation engine](app/Domains/Recommendation/RecommendationEngine.php) and its [ranking tests](tests/Feature/RecommendationEngineTest.php).

The Laravel 13 application reads discovery and trip data from PostgreSQL. Blade, Alpine.js and Tailwind CSS provide the interface. Vite builds the assets. Research tools run separately. Browsing works without a places API key. The optional map needs network access and coordinates.

## Business owners

Select business management when registering, or add it through Account settings after verifying your email. At `/business`, search for your establishment before submitting a new one. Upload redacted proof of authority and wait for an administrator to review it. One account can manage several establishments. Registration and publication are free.

Use the dashboard to propose changes to hours, amenities, rates, location, contacts and photos. Public information stays in place during review. See [administration](docs/administration.md) for claim and dispute decisions, [privacy](docs/LEGAL_AND_PRIVACY.md) for document retention and [local acceptance](docs/FINAL_ACCEPTANCE_REPORT.md) for test results.

## Local setup

Use PHP 8.5 with PDO PostgreSQL, PDO SQLite, cURL and the extensions required by Composer. Install Composer, Node.js 22 with npm and PostgreSQL 18. Use a dedicated local database and role.

For a fresh checkout, install the locked dependencies and copy the example environment file only if no local file exists.

```powershell
composer install
npm ci
if (-not (Test-Path .env)) { Copy-Item .env.example .env }
```

Set `APP_ENV=local`, `DB_CONNECTION=pgsql`, `DB_HOST=127.0.0.1` and `DB_DATABASE=lakbaylink_dev`. Set the local database username and password privately. Leave `DB_URL` unset and use `MAIL_MAILER=log` for local testing. Generate a key with `php artisan key:generate` only for a new installation without an application key. Replacing a key can make existing encrypted MFA secrets unreadable.

On a new, empty development database, run the following commands.

```sh
php artisan migrate --seed
npm run build
php artisan serve
```

Open the address printed by Artisan. Use `npm run dev` in another terminal for asset development. For an existing installation, check `php artisan migrate:status` and the [checkpoint](PROGRESS_CHECKPOINT.md) before changing data. Avoid reseeding an existing catalog.

## Catalog and review

The default local seed creates reference data and sample fixtures. Public browsing hides sample fixtures. A fresh installation can show an empty Explore page until it has reviewed destinations. For the current catalog use an authorized local database backup. The [catalog report](docs/REAL_DESTINATION_CATALOG_REPORT.md) describes earlier imports and corrections.

Preview a reviewed subset and export the current research backlog with these commands.

```sh
php artisan lakbay:import-research research/reports/reviewed-local-08.json --dry-run
php artisan lakbay:export-research-backlog
```

A preview writes no catalog records. Subset 08 depends on an existing National Museum listing. Do not replay the consolidated master or earlier campaigns as setup. Future discoveries go to the [administration queue](docs/administration.md) for review. Only confirmed prices support budget filters.

## Developer guides

- [Source collection](docs/data-collection.md) and [verification](docs/information-verification.md)
- [Recommendation rules](docs/recommendation-engine.md), [evaluation](docs/recommendation-evaluation.md) and [trip planning](docs/trip-planning.md)
- [Design system](docs/design-system.md) and [design references](docs/design-references.md)
- [Resource monitoring](docs/resource-monitoring.md) and [visitor analytics](docs/visitor-analytics.md)

## Project structure

- `app/Domains` contains Destinations, Discovery, Recommendation, TripPlanning, Administration and Shared.
- `app/Console/Commands` contains research discovery, import and export. Scheduled tasks live in `routes/console.php`.
- `resources/views`, `resources/css`, `resources/js` and `lang` contain templates, styles, browser behavior and translations.
- `database/migrations` and `database/seeders` define the schema and fixtures. See the [database diagram](docs/DATABASE_ERD.md).
- `research/schema`, `research/reports` and `research/exports` hold validation rules, reviewed evidence and catalog snapshots.
- `tests` contains PHPUnit and Playwright checks. See the [architecture audit](docs/ARCHITECTURE_AUDIT.md) for remaining work.

## Testing and troubleshooting

Clear cached configuration locally with `php artisan config:clear`. Leave database overrides out of the shell environment. The default suite uses in-memory SQLite. The PostgreSQL suite rebuilds the disposable local database `lakbaylink_test` using `lakbaylink_role`. Keep it separate from development and production.

```sh
php artisan test --compact
php vendor/phpunit/phpunit/phpunit -c phpunit.pgsql.xml --no-progress
node tests/playwright/verify-map.mjs
```

The browser check needs built assets, Playwright Chromium and a free loopback port 8797. It seeds temporary SQLite data and blocks external browser requests. If assets fail to load, check whether `public/hot` points to a running Vite server. For missing map markers check confirmed coordinates. For an empty list check publication state and active filters.

See [finalization requirements](docs/finalization/00_START_HERE.md) for local acceptance and production approval. The project has no verified public launch.

## Licensing

Laravel is available under the [MIT license](https://opensource.org/licenses/MIT). Destination photos have separate [source and license records](research/reports/commons-media-audit.json).
