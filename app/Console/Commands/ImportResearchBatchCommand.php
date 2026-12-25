<?php

namespace App\Console\Commands;

use App\Domains\Destinations\Models\Destination;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ImportResearchBatchCommand extends Command
{
    protected $signature = 'lakbay:import-research {file : Path to the research batch JSON file}';

    protected $description = 'Idempotently import an external research batch JSON into the local database without duplicates.';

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
        'day tour' => 'day_tour',
        'day_tour' => 'day_tour',
        'per cottage' => 'per_cottage',
        'per_cottage' => 'per_cottage',
        'per activity' => 'per_activity',
        'per_activity' => 'per_activity',
        'per group' => 'per_group',
        'per_group' => 'per_group',
    ];

    public function handle(): int
    {
        $path = (string) $this->argument('file');
        if (! is_file($path)) {
            $path = base_path($path);
        }
        if (! is_file($path)) {
            $this->error("Research file not found: {$this->argument('file')}");

            return self::FAILURE;
        }

        $decoded = json_decode((string) file_get_contents($path), true);
        if (! is_array($decoded) || ! isset($decoded['records']) || ! is_array($decoded['records'])) {
            $this->error('Invalid research batch JSON format. Expected top-level "records" array.');

            return self::FAILURE;
        }

        $researchDate = (string) ($decoded['research_date'] ?? now()->toDateString());
        $cats = DB::table('destination_categories')->pluck('id', 'slug');
        $cities = DB::table('cities')->pluck('id', 'slug');
        $units = DB::table('price_units')->pluck('id', 'code');
        $amenities = DB::table('amenities')->pluck('id', 'slug');

        $sourceId = $this->ensureInformationSource(basename($path));

        $counts = [
            'processed' => 0,
            'inserted' => 0,
            'updated' => 0,
            'published' => 0,
            'withheld_draft' => 0,
            'observations_added' => 0,
            'prices_upserted' => 0,
            'hours_upserted' => 0,
            'amenities_upserted' => 0,
        ];

        DB::transaction(function () use (
            $decoded,
            $researchDate,
            $cats,
            $cities,
            $units,
            $amenities,
            $sourceId,
            &$counts
        ) {
            foreach ($decoded['records'] as $record) {
                $name = trim((string) ($record['name'] ?? ''));
                if ($name === '') {
                    continue;
                }
                $counts['processed']++;

                $existing = $this->findMatchingDestination($name);
                $isNew = $existing === null;

                $categorySlug = (string) ($record['category'] ?? '');
                $categoryId = $cats[$categorySlug] ?? null;
                $cityId = $this->resolveCityId((string) ($record['address'] ?? ''), $cities);

                $evidenceLevel = mb_strtolower(trim((string) ($record['evidence_level'] ?? '')));
                $operatingStatusInput = mb_strtolower(trim((string) ($record['operating_status'] ?? '')));
                $pubRecommendation = mb_strtolower(trim((string) ($record['publication_recommendation'] ?? '')));
                $reviewText = trim((string) ($record['review'] ?? ($record['notes'] ?? '')));
                $reviewLower = mb_strtolower($reviewText);
                $sources = array_values(array_filter(array_map('strval', $record['sources'] ?? [])));
                $primarySourceUrl = $sources[0] ?? null;

                $requiresCategoryReview = str_contains($reviewLower, 'not a conventional walk-in')
                    || str_contains($reviewLower, 'confirm category eligibility')
                    || str_contains($reviewLower, 'hold pending');

                if ($pubRecommendation === 'hold') {
                    $isEligibleToPublish = false;
                } elseif (in_array($pubRecommendation, ['eligible', 'eligible_with_access_caveat', 'update_existing'], true) && ! empty($sources)) {
                    $isEligibleToPublish = true;
                } else {
                    $isEligibleToPublish = $operatingStatusInput !== 'unconfirmed'
                        && ! $requiresCategoryReview
                        && in_array($evidenceLevel, ['operator website', 'official website', 'direct verification'], true)
                        && ! empty($sources);
                }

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

                if ($isNew) {
                    if (! $categoryId || ! $cityId) {
                        $this->warn("Skipped new record '{$name}': missing resolvable category or city.");

                        continue;
                    }

                    $slug = Str::slug($name).'-'.substr(sha1(mb_strtolower($name)), 0, 6);
                    $destId = DB::table('destinations')->insertGetId([
                        'city_id' => $cityId,
                        'primary_category_id' => $categoryId,
                        'official_name' => $name,
                        'slug' => $slug,
                        'summary' => isset($record['description']) ? trim((string) $record['description']) : null,
                        'description' => isset($record['description']) ? trim((string) $record['description']) : null,
                        'address_line' => isset($record['address']) ? trim((string) $record['address']) : null,
                        'contact_phone' => $primaryPhone,
                        'contact_email' => isset($record['contact']['email']) ? trim((string) $record['contact']['email']) : null,
                        'official_website_url' => $primarySourceUrl,
                        'operating_status' => $isEligibleToPublish ? 'open' : 'unconfirmed',
                        'publication_status' => $isEligibleToPublish ? 'published' : 'draft',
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

                    $counts['inserted']++;
                    $fromStatus = null;
                    $toStatus = $isEligibleToPublish ? 'published' : 'draft';
                } else {
                    $destId = $existing->id;
                    $fromStatus = $existing->publication_status;
                    $updates = [];

                    // Preserve fuller existing verified fields unless explicitly superseded by relocation/operator evidence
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
                    if ($incomingDesc !== '' && ($forceAddressUpdate || empty($existing->description))) {
                        if ($existing->description !== $incomingDesc) {
                            $updates['description'] = $incomingDesc;
                        }
                    }
                    if ($incomingDesc !== '' && ($forceAddressUpdate || empty($existing->summary))) {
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

                    if ($primarySourceUrl && str_contains($evidenceLevel, 'operator')) {
                        // Prefer operator website over generic tourism directory URL
                        if (empty($existing->official_website_url) || str_contains((string) $existing->official_website_url, 'gov.ph')) {
                            $updates['official_website_url'] = $primarySourceUrl;
                        }
                    } elseif ($primarySourceUrl && empty($existing->official_website_url)) {
                        $updates['official_website_url'] = $primarySourceUrl;
                    }

                    if ($isEligibleToPublish) {
                        $updates['operating_status'] = 'open';
                        $updates['verification_status'] = 'verified';
                        $updates['last_verified_at'] = now();
                        if ($existing->publication_status !== 'published' && $existing->publication_status !== 'archived') {
                            $updates['publication_status'] = 'published';
                            $updates['published_at'] = $existing->published_at ?? now();
                        }
                    }

                    if (! empty($updates)) {
                        $updates['updated_at'] = now();
                        DB::table('destinations')->where('id', $destId)->update($updates);
                        $counts['updated']++;
                    }

                    $toStatus = $updates['publication_status'] ?? $existing->publication_status;
                }

                // Upsert mapped amenities (never inventing unverified amenities)
                $unmappedAmenities = [];
                foreach (($record['amenities'] ?? []) as $rawAmenity) {
                    $key = mb_strtolower(trim((string) $rawAmenity));
                    if (isset(self::AMENITY_MAP[$key]) && isset($amenities[self::AMENITY_MAP[$key]])) {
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
                        $counts['amenities_upserted']++;
                    } elseif ($key !== '') {
                        $unmappedAmenities[] = trim((string) $rawAmenity);
                    }
                }

                // Upsert supported prices with explicit unit & qualification
                foreach (($record['prices'] ?? []) as $price) {
                    if (! isset($price['min']) || ! is_numeric($price['min'])) {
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
                    DB::table('destination_prices')->updateOrInsert(
                        [
                            'destination_id' => $destId,
                            'price_unit_id' => $units[$unitCode],
                            'label' => Str::limit($label, 120, ''),
                        ],
                        [
                            'amount_min_php' => (float) $price['min'],
                            'amount_max_php' => isset($price['max']) && is_numeric($price['max']) ? (float) $price['max'] : null,
                            'is_estimated' => true,
                            'last_verified_at' => now(),
                            'updated_at' => now(),
                            'created_at' => now(),
                        ]
                    );
                    $counts['prices_upserted']++;
                }

                // Upsert operating hours when provided (supports structured `hours` or `opening_hours` string)
                if (! empty($record['hours']['opens']) && ! empty($record['hours']['closes'])) {
                    $days = mb_strtolower((string) ($record['hours']['days'] ?? ''));
                    if (str_contains($days, 'monday-sunday') || str_contains($days, 'daily')) {
                        $opens = strlen($record['hours']['opens']) === 5 ? $record['hours']['opens'].':00' : $record['hours']['opens'];
                        $closes = strlen($record['hours']['closes']) === 5 ? $record['hours']['closes'].':00' : $record['hours']['closes'];
                        $notes = isset($record['hours']['qualification']) ? Str::limit((string) $record['hours']['qualification'], 160, '') : null;

                        for ($day = 0; $day <= 6; $day++) {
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
                        $counts['hours_upserted'] += 7;
                    }
                } elseif (! empty($record['opening_hours']) && is_string($record['opening_hours'])) {
                    $hoursText = trim($record['opening_hours']);
                    if (preg_match('/^(\d{2}:\d{2})-(\d{2}:\d{2})\s+daily$/i', $hoursText, $m)) {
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
                        $counts['hours_upserted'] += 7;
                    } elseif (preg_match_all('/(\d{2}:\d{2})-(\d{2}:\d{2})/', $hoursText, $ms) && str_contains(mb_strtolower($hoursText), 'daily')) {
                        $firstOpen = $ms[1][0].':00';
                        $lastClose = $ms[2][count($ms[2]) - 1].':00';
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
                        $counts['hours_upserted'] += 7;
                    }
                }

                // Record source observations idempotently
                foreach ($sources as $url) {
                    $existsObs = DB::table('source_observations')
                        ->where('destination_id', $destId)
                        ->where('source_url', $url)
                        ->exists();
                    if (! $existsObs) {
                        DB::table('source_observations')->insert([
                            'information_source_id' => $sourceId,
                            'destination_id' => $destId,
                            'source_url' => $url,
                            'extracted_payload' => json_encode($record, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
                            'review_status' => $isEligibleToPublish ? 'accepted' : 'pending',
                            'retrieved_at' => now(),
                            'created_at' => now(),
                            'updated_at' => now(),
                        ]);
                        $counts['observations_added']++;
                    }
                }

                // Record verification finding idempotently
                $noteParts = ["Research batch {$researchDate} ({$record['evidence_level']})."];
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
                }
                if (! empty($unmappedAmenities)) {
                    $noteParts[] = 'Additional reported facilities: '.implode(', ', $unmappedAmenities).'.';
                }
                if (! $isEligibleToPublish) {
                    $noteParts[] = $requiresCategoryReview
                        ? 'Withheld in draft pending visitor-access / category review.'
                        : 'Withheld in draft pending operating-status confirmation.';
                }
                $evidenceNotes = implode(' ', $noteParts);
                $verStatus = $isEligibleToPublish ? 'verified' : 'needs_update';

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

                // Record publication transition when newly published
                if ($isEligibleToPublish && $fromStatus !== 'published' && $fromStatus !== 'archived') {
                    DB::table('publication_records')->insert([
                        'destination_id' => $destId,
                        'actor_id' => null,
                        'from_status' => $fromStatus,
                        'to_status' => 'published',
                        'reason' => self::AUTH_REASON,
                        'transitioned_at' => now(),
                    ]);
                    $counts['published']++;
                } elseif (! $isEligibleToPublish) {
                    $counts['withheld_draft']++;
                }
            }
        });

        $this->line(json_encode($counts, JSON_PRETTY_PRINT));

        return self::SUCCESS;
    }

    private function ensureInformationSource(string $filename): int
    {
        $name = "External Research Batch ({$filename})";
        $existing = DB::table('information_sources')->where('name', $name)->value('id');
        if ($existing) {
            return (int) $existing;
        }

        return (int) DB::table('information_sources')->insertGetId([
            'name' => $name,
            'source_type' => 'official_website',
            'base_url' => null,
            'reliability_tier' => 'high',
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function findMatchingDestination(string $name): ?Destination
    {
        $normalized = mb_strtolower(trim($name));
        $aliasGroups = [
            ['giant clam sanctuary', 'taklobo tours', 'giant clam sanctuary (taklobo tours)', 'taklobo tours giant clam sanctuary'],
            ['kapeweñoz v. mapa', 'kapeweñoz'],
        ];
        $candidates = [$normalized];
        foreach ($aliasGroups as $group) {
            if (in_array($normalized, $group, true)) {
                $candidates = array_values(array_unique(array_merge($candidates, $group)));
            }
        }

        return Destination::query()
            ->where('is_sample_data', false)
            ->get()
            ->first(fn (Destination $d): bool => in_array(mb_strtolower(trim($d->official_name)), $candidates, true));
    }

    /**
     * @param  \Illuminate\Support\Collection<string, int>  $cities
     */
    private function resolveCityId(string $address, $cities): ?int
    {
        $lower = mb_strtolower($address);
        if (str_contains($lower, 'samal')) {
            return $cities['samal-island'] ?? null;
        }
        if (str_contains($lower, 'davao')) {
            return $cities['davao-city'] ?? null;
        }

        return null;
    }
}
