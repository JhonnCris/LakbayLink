<?php

namespace App\Console\Commands;

use App\Domains\Destinations\CatalogRanges;
use App\Domains\Destinations\Models\Destination;
use App\Domains\Destinations\ResearchCity;
use App\Domains\Destinations\ResearchWebsite;
use Illuminate\Console\Command;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ImportResearchBatchCommand extends Command
{
    protected $signature = 'lakbay:import-research
        {file : Path to the research batch, master consolidated, or v2 standardized JSON file}
        {--dry-run : Validate and preview changes without modifying the database}
        {--report= : Optional path to write the structured JSON import report}
        {--include-legacy : When importing a consolidated master file, also process legacy_batches B01-B10}';

    protected $description = 'Idempotently validate and import an external research batch JSON into the local database without duplicates.';

    private const AUTH_REASON = 'Published under explicit owner directive: VERIFIED DESTINATION PUBLICATION AUTHORIZATION (2026-12-25).';

    /** @var array<string, string> */
    private const AMENITY_MAP = [
        'beach' => 'beachfront',
        'beachfront' => 'beachfront',
        'beachfront access' => 'beachfront',
        'cottages' => 'cottages',
        'open cottages' => 'cottages',
        'swimming pool' => 'pool',
        'adult pool' => 'pool',
        "children's pool" => 'pool',
        'two pools' => 'pool',
        'pool' => 'pool',
        'parking' => 'parking',
        'free parking' => 'parking',
        'accessible rooms' => 'accessible',
        'step-free access' => 'accessible',
        'accessible' => 'accessible',
        'wi-fi' => 'wifi',
        'wifi' => 'wifi',
        'power outlets' => 'outlets',
        'outlets' => 'outlets',
        'aircon' => 'aircon',
        'air conditioning' => 'aircon',
        'air-conditioned' => 'aircon',
    ];

    /** @var array<string, string> */
    private const PRICE_UNIT_MAP = [
        'per person' => 'per_person',
        'per_person' => 'per_person',
        'room per night' => 'per_night',
        'per night' => 'per_night',
        'per_night' => 'per_night',
        'entrance fee' => 'entrance_fee',
        'entrance_fee' => 'entrance_fee',
        'admission' => 'entrance_fee',
        'day tour' => 'day_tour',
        'day_tour' => 'day_tour',
        'per cottage' => 'per_cottage',
        'per_cottage' => 'per_cottage',
        'per activity' => 'per_activity',
        'per_activity' => 'per_activity',
        'per group' => 'per_group',
        'per_group' => 'per_group',
    ];

    /** @var list<list<string>> */
    private const ALIAS_GROUPS = [
        ['national museum of the philippines – davao & museo dabawenyo', 'national museum of the philippines – davao'],
        ['giant clam sanctuary', 'taklobo tours', 'giant clam sanctuary (taklobo tours)', 'taklobo tours giant clam sanctuary'],
        ['kapeweñoz v. mapa', 'kapeweñoz'],
        ['costa azalea - crusoe cabins', 'costa azalea', 'crusoe cabins'],
        ['pearl farm beach resort', 'pearl farm'],
        ['kadayawan cultural village', 'kadayawan village'],
        ['go hotels lanang - davao', 'go hotels lanang'],
        ['abreeza ayala malls', 'abreeza mall', 'ayala malls abreeza'],
        ['sm city davao', 'sm city davao (ecoland)', 'sm ecoland'],
        ['sm lanang (sm bowling)', 'sm lanang premier', 'sm lanang'],
        ['rancho palos verdes sports and country club', 'rancho palos verdes'],
    ];

    public function handle(): int
    {
        $path = $this->resolveFilePath((string) $this->argument('file'));
        if ($path === null) {
            $this->error('Use an existing JSON dataset inside research/.');

            return self::FAILURE;
        }

        $output = trim((string) $this->option('report'));
        $reportPath = $output === '' ? null : $this->resolveFilePath($output, report: true);
        if ($output !== '' && (! $reportPath || $path === $reportPath
            || ($this->option('dry-run') && strtolower(basename($reportPath)) === 'latest-import.json'))) {
            $this->error('Choose a separate JSON report under research/reports/. Reserve latest-import.json for completed imports.');

            return self::FAILURE;
        }

        $raw = file_get_contents($path);
        $decoded = json_decode($raw === false ? '' : $raw, true);
        if (! is_array($decoded)) {
            $this->error('Invalid JSON file. Unable to decode payload.');

            return self::FAILURE;
        }

        $dryRun = (bool) $this->option('dry-run');
        $includeLegacy = (bool) $this->option('include-legacy');
        $sourceBatches = $this->extractBatches($decoded, basename($path), $includeLegacy);

        if (empty($sourceBatches['destination_batches']) && empty($sourceBatches['media_manifest_items'])) {
            $this->error('Invalid research batch JSON format. Expected "records", "media_manifest", or "new_research.records".');

            return self::FAILURE;
        }

        try {
            $report = $this->processBatches($sourceBatches, $decoded, $path, $dryRun);
        } catch (\DomainException $error) {
            $this->error($error->getMessage());

            return self::FAILURE;
        }

        $reportJson = json_encode($report, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        $this->line($reportJson);
        if ($reportPath !== null) {
            try {
                app('files')->replace($reportPath, $reportJson.PHP_EOL, 0644);
            } catch (\Throwable $error) {
                report($error);
                $this->error($dryRun ? 'Preview report could not be saved.' : 'Import committed. Save the console report before retrying.');

                return self::FAILURE;
            }
            $this->info("Import report written to: {$reportPath}");
        }

        return self::SUCCESS;
    }

    public function reviewDrafts(array $records, bool $dryRun): array
    {
        $dataset = [
            'schema_version' => '2.0',
            'campaign_id' => 'admin-review',
            'records' => array_map(static fn (array $row) => array_intersect_key($row, array_flip(['name', 'category', 'address', 'sources'])) + ['publication_recommendation' => 'hold'], $records),
        ];

        return $this->processBatches($this->extractBatches($dataset, 'admin.json', false), $dataset, 'admin.json', $dryRun);
    }

    private function processBatches(array $sourceBatches, array $decoded, string $path, bool $dryRun): array
    {
        $cats = DB::table('destination_categories')->pluck('id', 'slug');
        $cities = DB::table('cities')->pluck('id', 'slug');
        $units = DB::table('price_units')->pluck('id', 'code');
        $amenities = DB::table('amenities')->pluck('id', 'slug');

        $report = [
            'dataset_file' => basename($path),
            'schema_version' => (string) ($decoded['schema_version'] ?? 'legacy-1'),
            'dataset_id' => (string) ($decoded['dataset_id'] ?? pathinfo($path, PATHINFO_FILENAME)),
            'campaign_id' => (string) ($decoded['campaign_id'] ?? ($decoded['new_research']['campaign_id'] ?? 'unspecified')),
            'dry_run' => $dryRun,
            'executed_at' => now()->toIso8601String(),
            'processed' => 0,
            'matched_existing' => 0,
            'inserted' => 0,
            'updated' => 0,
            'published' => 0,
            'withheld_draft' => 0,
            'enriched_only' => 0,
            'duplicates_prevented' => 0,
            'discovery_leads_skipped' => 0,
            'invalid_records' => 0,
            'conflicts_flagged' => 0,
            'observations_added' => 0,
            'prices_upserted' => 0,
            'hours_upserted' => 0,
            'amenities_upserted' => 0,
            'media_manifest_items' => count($sourceBatches['media_manifest_items']),
            'withheld_details' => [],
            'skipped_leads' => [],
            'media_manifest_review' => $sourceBatches['media_manifest_items'],
            'errors' => [],
        ];

        $legacyBatch = $report['schema_version'] === 'legacy-1'
            && preg_match('/^lakbaylink_research_batch(?:0[1-8]|10)\.json$/', basename($path))
            && realpath($path) === realpath(base_path('research/'.basename($path)));
        $runner = function () use ($sourceBatches, $cats, $cities, $units, $amenities, &$report, $dryRun, $legacyBatch): void {
            foreach ($sourceBatches['destination_batches'] as $batch) {
                $batchLabel = $batch['label'];
                $researchDate = $batch['research_date'];

                foreach ($batch['records'] as $index => $record) {
                    if (! is_array($record)) {
                        $report['invalid_records']++;
                        $report['errors'][] = "{$batchLabel}[{$index}]: record is not an object.";

                        continue;
                    }

                    // Skip photography manifest entries if mixed into records[]
                    if (! isset($record['name']) && isset($record['target'], $record['source_url'], $record['license'])) {
                        $report['media_manifest_items']++;
                        $report['media_manifest_review'][] = $record;

                        continue;
                    }

                    $this->processDestinationRecord(
                        record: $record,
                        legacyBatch: $legacyBatch,
                        batchLabel: $batchLabel,
                        researchDate: $researchDate,
                        cats: $cats,
                        cities: $cities,
                        units: $units,
                        amenities: $amenities,
                        report: $report,
                        dryRun: $dryRun,
                    );
                }
            }
        };

        if ($dryRun) {
            $runner();
        } else {
            $completed = DB::transaction(function () use ($runner): bool {
                // The importer matches names across batches before inserting observations.
                if (DB::connection()->getDriverName() === 'pgsql'
                    && ! DB::selectOne("select pg_try_advisory_xact_lock(hashtext('lakbaylink'), hashtext('import-research')) as acquired")->acquired) {
                    return false;
                }
                $runner();

                return true;
            });
            if (! $completed) {
                throw new \DomainException('Another research import is running. No changes were made. Retry after it finishes.');
            }
        }

        return $report;
    }

    /**
     * @param  array<string, mixed>  $decoded
     * @return array{
     *     destination_batches: list<array{label: string, research_date: string, records: list<mixed>}>,
     *     media_manifest_items: list<array<string, mixed>>
     * }
     */
    private function extractBatches(array $decoded, string $filename, bool $includeLegacy): array
    {
        $defaultDate = (string) ($decoded['research_date'] ?? now()->toDateString());
        $destinationBatches = [];
        $mediaManifestItems = [];

        if (isset($decoded['media_manifest']) && is_array($decoded['media_manifest'])) {
            foreach ($decoded['media_manifest'] as $item) {
                if (is_array($item)) {
                    $mediaManifestItems[] = $item;
                }
            }
        }

        // Consolidated master research format
        if (isset($decoded['legacy_batches']) || isset($decoded['new_research'])) {
            if ($includeLegacy && isset($decoded['legacy_batches']) && is_array($decoded['legacy_batches'])) {
                foreach ($decoded['legacy_batches'] as $legacyBatch) {
                    if (! is_array($legacyBatch) || ! isset($legacyBatch['payload']) || ! is_array($legacyBatch['payload'])) {
                        continue;
                    }
                    $batchId = (string) ($legacyBatch['batch_id'] ?? 'legacy');
                    $payload = $legacyBatch['payload'];
                    $records = isset($payload['records']) && is_array($payload['records']) ? $payload['records'] : [];

                    if ($this->isMediaManifestRecords($records)) {
                        foreach ($records as $item) {
                            if (is_array($item)) {
                                $mediaManifestItems[] = array_merge(['batch_id' => $batchId], $item);
                            }
                        }

                        continue;
                    }

                    $destinationBatches[] = [
                        'label' => "{$filename}#{$batchId}",
                        'research_date' => (string) ($payload['research_date'] ?? $defaultDate),
                        'records' => $records,
                    ];
                }
            }

            if (isset($decoded['new_research']['records']) && is_array($decoded['new_research']['records'])) {
                $campaignId = (string) ($decoded['new_research']['campaign_id'] ?? 'R-initial');
                $destinationBatches[] = [
                    'label' => "{$filename}#{$campaignId}",
                    'research_date' => $defaultDate,
                    'records' => $decoded['new_research']['records'],
                ];
            }

            return [
                'destination_batches' => $destinationBatches,
                'media_manifest_items' => $mediaManifestItems,
            ];
        }

        // Standard single-batch file (v1 or v2)
        if (isset($decoded['records']) && is_array($decoded['records'])) {
            if ($this->isMediaManifestRecords($decoded['records'])) {
                foreach ($decoded['records'] as $item) {
                    if (is_array($item)) {
                        $mediaManifestItems[] = $item;
                    }
                }
            } else {
                $destinationBatches[] = [
                    'label' => $filename,
                    'research_date' => $defaultDate,
                    'records' => $decoded['records'],
                ];
            }
        }

        return [
            'destination_batches' => $destinationBatches,
            'media_manifest_items' => $mediaManifestItems,
        ];
    }

    /**
     * @param  list<mixed>  $records
     */
    private function isMediaManifestRecords(array $records): bool
    {
        if (empty($records)) {
            return false;
        }
        foreach ($records as $record) {
            if (! is_array($record)) {
                return false;
            }
            if (isset($record['name']) || ! isset($record['target'], $record['source_url'], $record['license'])) {
                return false;
            }
        }

        return true;
    }

    /**
     * @param  array<string, mixed>  $record
     * @param  Collection<string, int>  $cats
     * @param  Collection<string, int>  $cities
     * @param  Collection<string, int>  $units
     * @param  Collection<string, int>  $amenities
     * @param  array<string, mixed>  $report
     */
    private function processDestinationRecord(
        bool $legacyBatch,
        array $record,
        string $batchLabel,
        string $researchDate,
        $cats,
        $cities,
        $units,
        $amenities,
        array &$report,
        bool $dryRun,
    ): void {
        $name = trim((string) ($record['name'] ?? ''));
        if ($name === '') {
            $report['invalid_records']++;
            $report['errors'][] = "{$batchLabel}: skipped record with empty name.";

            return;
        }

        $report['processed']++;
        $coords = $record['coordinates'] ?? null;
        if (($coords !== null && ! CatalogRanges::validPoint($coords['lat'] ?? null, $coords['lng'] ?? null))
            || ! CatalogRanges::validPrices($record['prices'] ?? [])) {
            $report['invalid_records']++;
            $report['errors'][] = "{$batchLabel}: invalid coordinates or PHP price range for {$name}.";

            return;
        }

        $sources = $this->sanitizeSourceUrls($record['sources'] ?? []);
        $pubRecommendation = mb_strtolower(trim((string) ($record['publication_recommendation'] ?? '')));
        $evidenceLevel = mb_strtolower(trim((string) ($record['evidence_level'] ?? '')));
        $operatingStatusInput = mb_strtolower(trim((string) ($record['operating_status'] ?? '')));
        $reviewText = trim((string) ($record['review'] ?? ($record['notes'] ?? '')));
        $reviewLower = mb_strtolower($reviewText);

        // Discovery leads with zero verifiable source URLs must be skipped without fabricating evidence.
        if (empty($sources)) {
            $report['discovery_leads_skipped']++;
            $report['skipped_leads'][] = [
                'name' => $name,
                'reason' => 'No verifiable http/https source URL provided (discovery lead only).',
            ];

            return;
        }

        $aliases = is_array($record['aliases'] ?? null)
            ? array_values(array_filter(array_map('strval', $record['aliases'])))
            : [];
        $existingRefId = isset($record['existing_destination_id']) && is_numeric($record['existing_destination_id'])
            ? (int) $record['existing_destination_id']
            : null;
        $existingRefSlug = isset($record['existing_slug']) && is_string($record['existing_slug'])
            ? trim($record['existing_slug'])
            : null;

        try {
            $existing = $this->findMatchingDestination($name, $aliases, $existingRefId, $existingRefSlug);
        } catch (\UnexpectedValueException $error) {
            $report['invalid_records']++;
            $report['errors'][] = "{$batchLabel}: skipped '{$name}'. ".$error->getMessage();

            return;
        }
        if ((! $legacyBatch && $pubRecommendation === 'update_existing' && ! $existing)
            || (isset($record['existing_destination_id']) && (! is_int($record['existing_destination_id']) || $existingRefId !== $existing?->id))
            || (isset($record['existing_slug']) && (! $existingRefSlug || $existingRefSlug !== $existing?->slug))) {
            $report['invalid_records']++;
            $report['errors'][] = "{$batchLabel}: skipped '{$name}' because the catalog references do not match.";

            return;
        }
        $address = trim((string) ($record['address'] ?? ''));
        $cityId = $cities[ResearchCity::fromAddress($address)] ?? null;
        $declaredCity = $record['city'] ?? null;
        $resolvedCityId = $cityId ?? $existing?->city_id;
        $invalidCity = $declaredCity !== null && (! in_array($declaredCity, ['davao-city', 'samal-island'], true)
            || ! isset($cities[$declaredCity]) || ($resolvedCityId !== null && $cities[$declaredCity] !== $resolvedCityId));
        if ($invalidCity || ($address !== '' && $cityId === null) || ($existing && $cityId !== null && $existing->city_id !== $cityId)) {
            $report['invalid_records']++;
            $report['errors'][] = "{$batchLabel}: skipped '{$name}' because the city is unsupported or conflicts with the address or catalog.";

            return;
        }
        $isNew = $existing === null;

        if (! $isNew) {
            $report['matched_existing']++;
            if (! $dryRun) {
                $existing = Destination::lockForUpdate()->findOrFail($existing->id);
            }
            if (DB::table('business_ownerships')->where('destination_id', $existing->id)->exists()) {
                $report['skipped_leads'][] = ['name' => $name, 'reason' => 'Owner-managed listing requires manual review.'];
                $report['discovery_leads_skipped']++;

                return;
            }
            if ($report['campaign_id'] === 'admin-review') {
                $report['duplicates_prevented']++;
                $report['skipped_leads'][] = ['name' => $name, 'reason' => 'Already in the catalog.'];

                return;
            }
            if (! $legacyBatch && $report['campaign_id'] !== 'R-initial' && $existing->publication_status !== 'draft') {
                $report['skipped_leads'][] = [
                    'name' => $name,
                    'reason' => 'Existing non-draft listing requires administrative review before changes.',
                ];
                $report['discovery_leads_skipped']++;

                return;
            }
            if ($pubRecommendation !== 'enrich_only' && $pubRecommendation !== 'update_existing' && $pubRecommendation !== 'hold') {
                $report['duplicates_prevented']++;
            }
        }

        $categorySlug = (string) ($record['category'] ?? '');
        $categoryId = $cats[$categorySlug] ?? null;

        $isEnrichOnly = $pubRecommendation === 'enrich_only';
        $isHold = $pubRecommendation === 'hold';
        $isConflictHold = $isHold && (
            str_contains($reviewLower, 'conflict')
            || str_contains($reviewLower, 'disputed')
            || str_contains($reviewLower, 'repeat discovery samal content')
            || str_contains($reviewLower, 'repeats discovery samal content')
            || str_contains($reviewLower, 'do not import their booking links')
            || str_contains($reviewLower, 'identity audit')
        );

        if ($isConflictHold) {
            $report['conflicts_flagged']++;
        }

        $requiresCategoryReview = str_contains($reviewLower, 'not a conventional walk-in')
            || str_contains($reviewLower, 'confirm category eligibility')
            || str_contains($reviewLower, 'hold pending');

        if ($isHold || $isEnrichOnly || $requiresCategoryReview || $existing?->publication_status === 'archived') {
            $isEligibleToPublish = false;
        } elseif (! $legacyBatch) {
            $isEligibleToPublish = $report['campaign_id'] === 'R-initial'
                && $operatingStatusInput === 'open'
                && in_array($pubRecommendation, ['eligible', 'eligible_with_access_caveat', 'update_existing'], true);
        } else {
            $isEligibleToPublish = in_array($operatingStatusInput, ['', 'open'], true)
                && (in_array($pubRecommendation, ['eligible', 'eligible_with_access_caveat', 'update_existing'], true)
                    || in_array($evidenceLevel, ['operator website', 'official website', 'direct verification'], true));
        }

        $operatorEvidence = $legacyBatch || in_array($evidenceLevel, ['operator website', 'official website'], true);
        $primarySourceUrl = $operatorEvidence && ! ResearchWebsite::isGovernmentSource($sources[0]) ? $sources[0] : null;
        $rawPhone = $record['contact']['phone'] ?? ($record['phone'] ?? null);
        $phoneList = is_array($rawPhone)
            ? array_values(array_filter(array_map('trim', array_map('strval', $rawPhone))))
            : (trim((string) $rawPhone) !== '' ? [trim((string) $rawPhone)] : []);
        $primaryPhone = $phoneList[0] ?? null;
        $extraPhones = count($phoneList) > 1 ? array_slice($phoneList, 1) : [];

        $forceAddressUpdate = str_contains($reviewLower, 'replace old')
            || str_contains($reviewLower, 'relocated')
            || str_contains($reviewLower, 'relocation')
            || str_contains($reviewLower, 'prefer operator address')
            || str_contains($reviewLower, 'retain street only');

        $hasUnverifiedLookalikeWarning = str_contains($reviewLower, 'do not import their booking links')
            || str_contains($reviewLower, 'repeat discovery samal content');

        if ($hasUnverifiedLookalikeWarning || $existing?->verification_status === 'disputed') {
            $isEligibleToPublish = false;
        }
        $evidenceOnly = $isHold || $hasUnverifiedLookalikeWarning || $requiresCategoryReview || $existing?->verification_status === 'disputed'
            || ($existing && $existing->publication_status !== 'draft' && ! $isEligibleToPublish && ! $isEnrichOnly);
        $visitorNotes = [];
        if (! $evidenceOnly && ($isEligibleToPublish || $isEnrichOnly)) {
            foreach (['transportation' => 'transportation_guidance', 'accessibility' => 'accessibility_notes', 'visitor_policies' => 'policies'] as $key => $column) {
                $value = $record[$key] ?? null;
                $lines = $key === 'transportation' ? [$value] : (is_array($value) ? $value : []);
                $notes = collect($lines)->filter(fn ($line) => is_string($line))
                    ->map(fn (string $line) => trim($line))->filter()->unique()->implode(' ');
                if ($notes !== '' && blank($existing?->{$column})) {
                    $visitorNotes[$column] = $notes;
                }
            }
        }

        $destId = null;
        $fromStatus = null;
        $toStatus = null;

        if ($isNew) {
            if (! $categoryId || ! $cityId) {
                $report['invalid_records']++;
                $report['errors'][] = "{$batchLabel}: skipped new record '{$name}' (missing resolvable category '{$categorySlug}' or city from address).";

                return;
            }

            if ($isEnrichOnly) {
                $report['invalid_records']++;
                $report['errors'][] = "{$batchLabel}: skipped enrich_only record '{$name}' because no existing destination matched.";

                return;
            }

            $slug = Str::slug($name).'-'.substr(sha1(mb_strtolower($name)), 0, 6);
            $fromStatus = null;
            $toStatus = $isEligibleToPublish ? 'published' : 'draft';
            $report['inserted']++;

            if (! $dryRun) {
                $lat = $coords['lat'] ?? null;
                $lng = $coords['lng'] ?? null;

                $destId = DB::table('destinations')->insertGetId([
                    ...$visitorNotes,
                    'city_id' => $cityId,
                    'primary_category_id' => $categoryId,
                    'official_name' => $name,
                    'slug' => $slug,
                    'summary' => isset($record['description']) ? trim((string) $record['description']) : null,
                    'description' => isset($record['description']) ? trim((string) $record['description']) : null,
                    'address_line' => isset($record['address']) ? trim((string) $record['address']) : null,
                    'latitude' => $lat,
                    'longitude' => $lng,
                    'contact_phone' => $evidenceOnly ? null : $primaryPhone,
                    'contact_email' => ! $evidenceOnly && isset($record['contact']['email']) ? trim((string) $record['contact']['email']) : null,
                    'official_website_url' => $evidenceOnly ? null : $primarySourceUrl,
                    'operating_status' => $isEligibleToPublish ? 'open' : 'unconfirmed',
                    'publication_status' => $toStatus,
                    'verification_status' => $isEligibleToPublish ? 'verified' : 'unverified',
                    'is_sample_data' => false,
                    'last_verified_at' => $isEligibleToPublish ? now() : null,
                    'published_at' => $isEligibleToPublish ? now() : null,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);

                DB::table('destination_category_assignments')->updateOrInsert([
                    'destination_id' => $destId,
                    'category_id' => $categoryId,
                ]);
            }
        } else {
            $destId = $existing->id;
            $fromStatus = $existing->publication_status;
            $updates = $visitorNotes;

            if ($evidenceOnly && $fromStatus === 'draft' && $legacyBatch && $forceAddressUpdate
                && ! $hasUnverifiedLookalikeWarning && $address !== '' && $address !== $existing->address_line) {
                $updates['address_line'] = $address;
            }

            if (! $evidenceOnly) {
                if (mb_strtolower(trim($existing->official_name)) !== mb_strtolower($name) && str_contains($reviewLower, 'branch matching')) {
                    $updates['official_name'] = $name;
                }

                $incomingAddress = trim((string) ($record['address'] ?? ''));
                if ($incomingAddress !== '' && ($forceAddressUpdate || str_contains($reviewLower, 'branch matching') || empty($existing->address_line) || mb_strlen($incomingAddress) > mb_strlen((string) $existing->address_line))) {
                    if ($existing->address_line !== $incomingAddress) {
                        $updates['address_line'] = $incomingAddress;
                    }
                }

                $incomingDesc = trim((string) ($record['description'] ?? ''));
                if ($incomingDesc !== '' && ! $isHold && ($forceAddressUpdate || empty($existing->description))) {
                    if ($existing->description !== $incomingDesc) {
                        $updates['description'] = $incomingDesc;
                    }
                }
                if ($incomingDesc !== '' && ! $isHold && ($forceAddressUpdate || empty($existing->summary))) {
                    if ($existing->summary !== $incomingDesc) {
                        $updates['summary'] = $incomingDesc;
                    }
                }

                if ($primaryPhone !== null && empty($existing->contact_phone)) {
                    $updates['contact_phone'] = $primaryPhone;
                }
                $email = trim((string) ($record['contact']['email'] ?? ''));
                if ($email !== '' && empty($existing->contact_email)) {
                    $updates['contact_email'] = $email;
                }

                if ($primarySourceUrl && str_contains($evidenceLevel, 'operator') && ! $isHold) {
                    if (empty($existing->official_website_url) || str_contains((string) $existing->official_website_url, 'gov.ph')) {
                        $updates['official_website_url'] = $primarySourceUrl;
                    }
                } elseif ($primarySourceUrl && empty($existing->official_website_url) && ! $isHold) {
                    $updates['official_website_url'] = $primarySourceUrl;
                }
            }

            if ($isEligibleToPublish && ($fromStatus !== 'published'
                || $existing->operating_status !== 'open'
                || $existing->verification_status !== 'verified'
                || $existing->last_verified_at === null
                || $existing->last_verified_at->toDateString() < $researchDate)) {
                $updates['operating_status'] = 'open';
                $updates['verification_status'] = 'verified';
                $updates['last_verified_at'] = now();
                if ($existing->publication_status !== 'published' && $existing->publication_status !== 'archived') {
                    $updates['publication_status'] = 'published';
                    $updates['published_at'] = $existing->published_at ?? now();
                }
            }

            if (! empty($updates)) {
                $report['updated']++;
                if (! $dryRun) {
                    $updates['updated_at'] = now();
                    DB::table('destinations')->where('id', $destId)->update($updates);
                }
            }

            $toStatus = $updates['publication_status'] ?? $existing->publication_status;
            if ($isEnrichOnly) {
                $report['enriched_only']++;
            }
        }

        // Upsert mapped amenities (never inferring unverified amenities)
        $unmappedAmenities = [];
        if (! $evidenceOnly) {
            foreach (($record['amenities'] ?? []) as $rawAmenity) {
                $key = mb_strtolower(trim((string) $rawAmenity));
                if (isset(self::AMENITY_MAP[$key]) && isset($amenities[self::AMENITY_MAP[$key]])) {
                    if (! $dryRun && $destId !== null) {
                        DB::table('destination_amenities')->updateOrInsert(
                            [
                                'destination_id' => $destId,
                                'amenity_id' => $amenities[self::AMENITY_MAP[$key]],
                            ],
                            [
                                'confirmation_status' => 'confirmed_yes',
                                'last_verified_at' => now(),
                            ]
                        );
                    }
                    $report['amenities_upserted']++;
                } elseif ($key !== '') {
                    $unmappedAmenities[] = trim((string) $rawAmenity);
                }
            }
        }

        // Upsert supported prices with explicit unit & qualification (never turning menu items into budget ranges)
        if (! $evidenceOnly) {
            foreach (($record['prices'] ?? []) as $price) {
                if (! is_array($price) || ! isset($price['min']) || ! is_numeric($price['min'])) {
                    continue;
                }
                $unitKey = mb_strtolower(trim((string) ($price['unit'] ?? '')));
                $unitCode = self::PRICE_UNIT_MAP[$unitKey] ?? null;
                if (! $unitCode || ! isset($units[$unitCode])) {
                    continue;
                }
                $label = trim((string) ($price['qualification'] ?? 'Advertised rate'));
                if (isset($price['occupancy'])) {
                    $label = "For {$price['occupancy']} guests — {$label}";
                }
                if (! $dryRun && $destId !== null) {
                    DB::table('destination_prices')->updateOrInsert(
                        [
                            'destination_id' => $destId,
                            'price_unit_id' => $units[$unitCode],
                            'label' => Str::limit($label, 120, ''),
                        ],
                        [
                            'amount_min_php' => (float) $price['min'],
                            'amount_max_php' => isset($price['max']) && is_numeric($price['max']) ? (float) $price['max'] : null,
                            'is_estimated' => (float) $price['min'] > 0,
                            'last_verified_at' => now(),
                            'updated_at' => now(),
                            'created_at' => now(),
                        ]
                    );
                }
                $report['prices_upserted']++;
            }
        }

        // Upsert operating hours only when explicitly structured & not enrich_only / hold
        $hoursNote = null;
        if (! $isEnrichOnly && ! $evidenceOnly) {
            if (! empty($record['hours']['opens']) && ! empty($record['hours']['closes'])) {
                $days = mb_strtolower((string) ($record['hours']['days'] ?? ''));
                $openDays = match (trim($days)) {
                    'monday-saturday' => range(1, 6),
                    'monday-sunday', 'daily' => range(0, 6),
                    default => [],
                };
                if ($openDays !== []) {
                    $opens = strlen($record['hours']['opens']) === 5 ? $record['hours']['opens'].':00' : $record['hours']['opens'];
                    $closes = strlen($record['hours']['closes']) === 5 ? $record['hours']['closes'].':00' : $record['hours']['closes'];
                    $notes = isset($record['hours']['qualification']) ? Str::limit((string) $record['hours']['qualification'], 160, '') : null;

                    if (! $dryRun && $destId !== null) {
                        foreach ($openDays as $day) {
                            DB::table('operating_hours')->updateOrInsert(
                                ['destination_id' => $destId, 'day_of_week' => $day],
                                [
                                    'opens_at' => $opens,
                                    'closes_at' => $closes,
                                    'is_closed' => false,
                                    'is_24_hours' => false,
                                    'notes' => $notes,
                                ]
                            );
                        }
                    }
                    $report['hours_upserted'] += count($openDays);
                }
            } elseif (! empty($record['opening_hours']) && is_string($record['opening_hours'])) {
                $hoursText = trim($record['opening_hours']);
                if (preg_match('/^(\d{2}:\d{2})-(\d{2}:\d{2})\s+daily$/i', $hoursText, $m)) {
                    if (! $dryRun && $destId !== null) {
                        for ($day = 0; $day <= 6; $day++) {
                            DB::table('operating_hours')->updateOrInsert(
                                ['destination_id' => $destId, 'day_of_week' => $day],
                                [
                                    'opens_at' => $m[1].':00',
                                    'closes_at' => $m[2].':00',
                                    'is_closed' => false,
                                    'is_24_hours' => false,
                                    'notes' => 'Advertised regular hours; holiday exceptions unknown.',
                                ]
                            );
                        }
                    }
                    $report['hours_upserted'] += 7;
                } elseif ($legacyBatch && preg_match_all('/(\d{2}:\d{2})-(\d{2}:\d{2})/', $hoursText, $ms) && str_contains(mb_strtolower($hoursText), 'daily')) {
                    $firstOpen = $ms[1][0].':00';
                    $lastClose = $ms[2][count($ms[2]) - 1].':00';
                    if (! $dryRun && $destId !== null) {
                        for ($day = 0; $day <= 6; $day++) {
                            DB::table('operating_hours')->updateOrInsert(
                                ['destination_id' => $destId, 'day_of_week' => $day],
                                [
                                    'opens_at' => $firstOpen,
                                    'closes_at' => $lastClose,
                                    'is_closed' => false,
                                    'is_24_hours' => false,
                                    'notes' => Str::limit("Split schedule: {$hoursText}", 160, ''),
                                ]
                            );
                        }
                    }
                    $report['hours_upserted'] += 7;
                }
            } elseif (! empty($record['opening_hours']) && is_array($record['opening_hours'])) {
                $parts = [];
                foreach ($record['opening_hours'] as $k => $v) {
                    if (is_scalar($v)) {
                        $parts[] = "{$k}: {$v}";
                    }
                }
                if (! empty($parts)) {
                    $hoursNote = 'Reported operating schedule (day exceptions unconfirmed): '.implode('; ', $parts).'.';
                }
            }
        } elseif (! empty($record['opening_hours']) && is_array($record['opening_hours'])) {
            $parts = [];
            foreach ($record['opening_hours'] as $k => $v) {
                if (is_scalar($v)) {
                    $parts[] = "{$k}: {$v}";
                }
            }
            if (! empty($parts)) {
                $hoursNote = 'Reported operating schedule (pending confirmation): '.implode('; ', $parts).'.';
            }
        }

        // Record source observations idempotently
        foreach ($sources as $url) {
            if ($destId !== null && DB::table('source_observations')
                ->where('destination_id', $destId)
                ->where('source_url', $url)
                ->exists()) {
                continue;
            }

            if (! $dryRun && $destId !== null) {
                DB::table('source_observations')->insert([
                    'information_source_id' => $this->ensureInformationSource($batchLabel, $url, $primarySourceUrl),
                    'destination_id' => $destId,
                    'source_url' => $url,
                    'extracted_payload' => json_encode($record, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
                    'review_status' => ($isEligibleToPublish && ! $hasUnverifiedLookalikeWarning) ? 'accepted' : 'pending',
                    'retrieved_at' => now(),
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
            $report['observations_added']++;
        }

        // Record verification finding idempotently
        $evidenceLabel = $record['evidence_level'] ?? 'source-reported';
        $noteParts = ["Research batch {$researchDate} ({$evidenceLabel})."];
        if ($reviewText !== '') {
            $noteParts[] = $reviewText;
        }
        if (! empty($extraPhones)) {
            $noteParts[] = 'Additional contact phone(s): '.implode(', ', $extraPhones).'.';
        }
        if (! empty($record['hours']['advertised'])) {
            $noteParts[] = 'Advertised hours (unconfirmed): '.$record['hours']['advertised'].'.';
        } elseif (! empty($record['opening_hours']) && is_string($record['opening_hours'])) {
            $noteParts[] = 'Advertised regular hours: '.$record['opening_hours'].'.';
        } elseif ($hoursNote !== null) {
            $noteParts[] = $hoursNote;
        }
        if (! empty($record['pricing_observations']) && is_array($record['pricing_observations'])) {
            $items = [];
            foreach ($record['pricing_observations'] as $po) {
                if (is_array($po) && isset($po['item'], $po['amount_php'])) {
                    $unit = is_string($po['unit'] ?? null) ? trim($po['unit']) : '';
                    $items[] = trim("{$po['item']}: PHP {$po['amount_php']} {$unit}");
                }
            }
            if (! empty($items)) {
                $noteParts[] = 'Reported prices (effective date unspecified, not a per-person budget range): '.implode(', ', $items).'.';
            }
        }
        if (! empty($unmappedAmenities)) {
            $noteParts[] = 'Additional reported facilities: '.implode(', ', $unmappedAmenities).'.';
        }
        if (! empty($record['unresolved_fields']) && is_array($record['unresolved_fields'])) {
            $noteParts[] = 'Unresolved fields: '.implode(', ', array_map('strval', $record['unresolved_fields'])).'.';
        }
        if ($evidenceOnly && $fromStatus === 'published') {
            $noteParts[] = 'Existing listing retained. Proposed changes withheld pending review.';
        } elseif ($isEnrichOnly) {
            $noteParts[] = 'Enrichment only; existing publication status and hours preserved.';
        } elseif (! $isEligibleToPublish) {
            $noteParts[] = $hasUnverifiedLookalikeWarning
                ? 'Source identity audit hold: lookalike domains flagged; existing published listing preserved.'
                : ($requiresCategoryReview
                    ? 'Withheld in draft pending visitor-access / category review.'
                    : 'Withheld in draft pending operating-status / source verification.');
        }

        $evidenceNotes = implode(' ', $noteParts);
        $verStatus = ($isEligibleToPublish || ($isEnrichOnly && ! $evidenceOnly && ! $isNew && $fromStatus === 'published'))
            ? 'verified'
            : ($isConflictHold ? 'disputed' : 'needs_update');

        if (! $dryRun && $destId !== null) {
            $existsVer = DB::table('verification_records')
                ->where('destination_id', $destId)
                ->where('status', $verStatus)
                ->where('evidence_notes', $evidenceNotes)
                ->exists();
            if (! $existsVer) {
                DB::table('verification_records')->insert([
                    'destination_id' => $destId,
                    'reviewer_id' => null,
                    'status' => $verStatus,
                    'evidence_notes' => $evidenceNotes,
                    'reviewed_at' => now(),
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }

        // Record publication transition when newly published
        if ($isEligibleToPublish && $fromStatus !== 'published' && $fromStatus !== 'archived') {
            if (! $dryRun && $destId !== null) {
                DB::table('publication_records')->insert([
                    'destination_id' => $destId,
                    'actor_id' => null,
                    'from_status' => $fromStatus,
                    'to_status' => 'published',
                    'reason' => self::AUTH_REASON,
                    'transitioned_at' => now(),
                ]);
            }
            $report['published']++;
        } elseif (! $isEligibleToPublish && ! $isEnrichOnly) {
            $report['withheld_draft']++;
            $report['withheld_details'][] = [
                'name' => $name,
                'status' => $toStatus ?? 'draft',
                'reason' => $hasUnverifiedLookalikeWarning
                    ? 'Source identity audit hold (existing listing preserved).'
                    : ($reviewText !== '' ? Str::limit($reviewText, 160, '...') : 'Operating status or source verification pending.'),
            ];
        }
    }

    /**
     * @param  mixed  $rawSources
     * @return list<string>
     */
    private function sanitizeSourceUrls($rawSources): array
    {
        if (! is_array($rawSources)) {
            return [];
        }

        $clean = [];
        foreach ($rawSources as $item) {
            $url = is_array($item) ? trim((string) ($item['url'] ?? '')) : trim((string) $item);
            if ($url === '') {
                continue;
            }
            $scheme = mb_strtolower((string) parse_url($url, PHP_URL_SCHEME));
            if (! in_array($scheme, ['http', 'https'], true)) {
                continue;
            }
            if (! filter_var($url, FILTER_VALIDATE_URL)) {
                continue;
            }
            $clean[] = $url;
        }

        return array_values(array_unique($clean));
    }

    private function ensureInformationSource(string $label, string $url, ?string $operatorUrl): int
    {
        [$prefix, $type] = match (true) {
            ResearchWebsite::isGovernmentSource($url) => ['Government Research', 'official_tourism'],
            $operatorUrl !== null && parse_url($operatorUrl, PHP_URL_HOST) === parse_url($url, PHP_URL_HOST) => ['External Research', 'official_website'],
            default => ['Secondary Research', 'secondary'],
        };
        $name = Str::limit("{$prefix} Batch ({$label})", 155, '');
        $existing = DB::table('information_sources')->where('name', $name)->value('id');
        if ($existing) {
            return (int) $existing;
        }

        return (int) DB::table('information_sources')->insertGetId([
            'name' => $name,
            'source_type' => $type,
            'base_url' => null,
            'reliability_tier' => $type === 'secondary' ? 'standard' : 'high',
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    /**
     * @param  list<string>  $aliases
     */
    private function findMatchingDestination(string $name, array $aliases = [], ?int $existingId = null, ?string $existingSlug = null): ?Destination
    {
        $candidates = array_values(array_unique(array_map(
            fn (string $v): string => mb_strtolower(trim($v)),
            array_merge([$name], $aliases)
        )));

        foreach (self::ALIAS_GROUPS as $group) {
            foreach ($candidates as $cand) {
                if (in_array($cand, $group, true)) {
                    $candidates = array_values(array_unique(array_merge($candidates, $group)));

                    break;
                }
            }
        }

        $query = Destination::query()->where('is_sample_data', false);
        if ($existingId !== null || $existingSlug !== null) {
            $match = $existingId !== null ? $query->find($existingId) : $query->where('slug', $existingSlug)->first();
            if (! $match || ! in_array(mb_strtolower(trim($match->official_name)), $candidates, true)) {
                throw new \UnexpectedValueException('The catalog reference must match the name or a reviewed alias.');
            }

            return $match;
        }
        if (DB::connection()->getDriverName() === 'pgsql') {
            $query->whereIn(DB::raw('lower(trim(official_name))'), $candidates)->limit(2);
        }
        $matches = $query->get()->filter(fn (Destination $d): bool => in_array(mb_strtolower(trim($d->official_name)), $candidates, true));
        if ($matches->count() > 1) {
            throw new \UnexpectedValueException('Multiple matches. Specify the reviewed catalog ID or slug.');
        }

        return $matches->first();
    }

    private function resolveFilePath(string $input, bool $report = false): ?string
    {
        $input = str_replace('\\', '/', $input);
        if (str_contains($input, "\0") || str_contains($input, '://') || str_starts_with($input, '//')
            || in_array('..', explode('/', $input), true) || ! preg_match('/^[^:]+\.json$/iD', basename($input))) {
            return null;
        }
        $path = preg_match('~^(?:[A-Za-z]:)?/~', $input) ? $input : base_path($input);
        $parent = realpath(dirname($path));
        $root = realpath(base_path($report ? 'research/reports' : 'research'));
        if (! $parent || ! $root || is_link($path)) {
            return null;
        }
        if (! str_starts_with($parent.DIRECTORY_SEPARATOR, $root.DIRECTORY_SEPARATOR)) {
            return null;
        }
        if (! $report) {
            return is_file($path) && is_readable($path) ? realpath($path) ?: null : null;
        }
        if (! is_writable($parent)) {
            return null;
        }
        if (file_exists($path)) {
            $previous = is_file($path) ? json_decode((string) file_get_contents($path), true) : null;
            if (! isset($previous['dataset_file'], $previous['dry_run'], $previous['processed'])) {
                return null;
            }
        }

        return $parent.DIRECTORY_SEPARATOR.basename($input);
    }
}
