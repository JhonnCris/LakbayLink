# LakbayLink — Consolidated Defect Register

| ID | Severity | Finding | Root Cause | Resolution | Status |
|---|---|---|---|---|---|
| **DEF-01** | High | Batch 5 `artisan test --no-ansi --colors=never` returned exit `1` despite 42/42 passing | Flag collision in Laravel 13 JSON test runner wrapper | Documented; standardized on `php vendor/bin/phpunit --colors=never` (Exit `0`, 49/49 passed) | **Resolved** |
| **DEF-02** | High | `SourceCollectionService` previously fell back `url` to `$source->base_url`, creating spurious `official_website_url` update proposals | Default fallback conflated feed URL with establishment homepage | Keep `url = null` when record omits its own `url`; verified in `SourceCollectionAndMfaTest` | **Resolved** |
| **DEF-03** | Medium | `DatabaseSeeder` unconditionally invoked `DemoCatalogSeeder` even in production | Missing environment guard | Guarded with `if (! app()->environment('production'))` | **Resolved** |
| **DEF-04** | Medium | `totp_secret` and `mfa_recovery_codes` needed model-level hiding | Missing from `User::$hidden` | Added to `#[Hidden([...])]` attribute on `App\Models\User` | **Resolved** |
| **DEF-05** | Medium | Local dev runs on SQLite rather than PostgreSQL 18 | `pdo_pgsql`, `pgsql`, `intl` not permanently enabled in `C:\xampp\php\php.ini` | DLLs verified loadable via `php -d`; documented cutover in `DEPLOYMENT_GUIDE.md` | **Pending Owner Cutover** |
| **DEF-06** | Low | External live tourism websites not crawled inside offline sandbox | Sandbox has no outbound internet | Extraction pipeline tested with controlled JSON-LD & JSON fixtures; owner can run `/admin/sources` live outside sandbox | **Environment Limit** |
