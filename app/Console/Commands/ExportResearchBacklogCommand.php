<?php

namespace App\Console\Commands;

use App\Domains\Destinations\ResearchWebsite;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class ExportResearchBacklogCommand extends Command
{
    protected $signature = 'lakbay:export-research-backlog
        {--output-dir=research/exports : Directory where snapshot, backlog, and gap JSON files are written}';

    protected $description = 'Export research-safe catalog snapshot, destination-level research backlog, and geographic/category coverage gaps.';

    /** @var array<string, int> */
    private const CATEGORY_TARGETS = [
        'dining' => 25,
        'cafes' => 20,
        'beaches' => 20,
        'hotels' => 20,
        'stays' => 10,
        'nature' => 10,
        'culture' => 10,
        'recreation' => 10,
    ];

    /** @var array<string, string> */
    private const CATEGORY_CAMPAIGNS = [
        'dining' => 'R01',
        'cafes' => 'R02',
        'beaches' => 'R03',
        'hotels' => 'R04',
        'stays' => 'R05',
        'nature' => 'R06',
        'culture' => 'R07',
        'recreation' => 'R08',
    ];

    public function handle(): int
    {
        $outputDir = $this->resolveOutputDir((string) $this->option('output-dir'));
        if (! is_dir($outputDir)) {
            mkdir($outputDir, 0775, true);
        }

        $destinations = DB::table('destinations')
            ->join('destination_categories', 'destinations.primary_category_id', '=', 'destination_categories.id')
            ->join('cities', 'destinations.city_id', '=', 'cities.id')
            ->where('destinations.is_sample_data', false)
            ->orderBy('destinations.id')
            ->select([
                'destinations.id',
                'destinations.official_name',
                'destinations.slug',
                'destinations.address_line',
                'destinations.latitude',
                'destinations.longitude',
                'destinations.contact_phone',
                'destinations.contact_email',
                'destinations.official_website_url',
                'destinations.official_booking_url',
                'destinations.transportation_guidance',
                'destinations.accessibility_notes',
                'destinations.policies',
                'destinations.publication_status',
                'destinations.verification_status',
                'destinations.operating_status',
                'destinations.last_verified_at',
                'destinations.published_at',
                'destination_categories.slug as category_slug',
                'destination_categories.name as category_name',
                'cities.slug as city_slug',
                'cities.name as city_name',
            ])
            ->get();

        $sourcesByDest = DB::table('source_observations')
            ->whereNotNull('destination_id')
            ->select('destination_id', 'source_url', 'review_status')
            ->get()
            ->groupBy('destination_id');

        $pricesByDest = DB::table('destination_prices')
            ->get(['destination_id', 'is_estimated', 'last_verified_at'])
            ->groupBy('destination_id');

        $hoursCountByDest = DB::table('operating_hours')
            ->selectRaw('destination_id, count(*) as c')
            ->groupBy('destination_id')
            ->pluck('c', 'destination_id');

        $amenitiesByDest = DB::table('destination_amenities')
            ->join('amenities', 'destination_amenities.amenity_id', '=', 'amenities.id')
            ->where('destination_amenities.confirmation_status', 'confirmed_yes')
            ->select('destination_amenities.destination_id', 'amenities.slug')
            ->get()
            ->groupBy('destination_id');

        $mediaByDest = DB::table('destination_media')
            ->leftJoin('media_licenses', 'destination_media.media_license_id', '=', 'media_licenses.id')
            ->select('destination_media.destination_id', 'destination_media.source_url', 'media_licenses.code as license_code', 'destination_media.is_illustrative')
            ->get()
            ->groupBy('destination_id');

        $verificationsByDest = DB::table('verification_records')
            ->orderByDesc('reviewed_at')
            ->select('destination_id', 'status', 'evidence_notes', 'reviewed_at')
            ->get()
            ->groupBy('destination_id');

        $generatedAt = now()->toIso8601String();

        $snapshotItems = [];
        $backlogItems = [];

        $completeness = [
            'total_real' => $destinations->count(),
            'published' => 0,
            'draft' => 0,
            'archived' => 0,
            'verified_coordinates' => 0,
            'confirmed_pricing' => 0,
            'estimated_pricing' => 0,
            'confirmed_hours' => 0,
            'official_website' => 0,
            'contact_phone' => 0,
            'contact_email' => 0,
            'amenities_mapped' => 0,
            'accessibility_notes' => 0,
            'visitor_policies' => 0,
            'transportation_guidance' => 0,
            'authorized_photos' => 0,
            'disputed_or_conflicting' => 0,
            'stale_evidence' => 0,
        ];

        $categoryPublished = [];
        $categoryDraft = [];
        $categoryArchived = [];
        $cityPublished = [];
        $cityDraft = [];

        foreach ($destinations as $d) {
            $destSources = ($sourcesByDest[$d->id] ?? collect())->pluck('source_url')->filter()->unique()->values()->all();
            $destPrices = $pricesByDest[$d->id] ?? collect();
            $destHoursCount = (int) ($hoursCountByDest[$d->id] ?? 0);
            $destAmenities = ($amenitiesByDest[$d->id] ?? collect())->pluck('slug')->unique()->values()->all();
            $destMedia = ($mediaByDest[$d->id] ?? collect())->where('is_illustrative', false)->values();
            $destVerifications = $verificationsByDest[$d->id] ?? collect();

            $usable = $d->verification_status !== 'disputed';
            $hasCoords = $usable && $d->latitude !== null && $d->longitude !== null;
            $hasPrices = $usable && $destPrices->where('is_estimated', false)->whereNotNull('last_verified_at')->isNotEmpty();
            $hasEstimates = $usable && $destPrices->contains('is_estimated', true);
            $hasHours = $usable && $destHoursCount > 0;
            $hasWebsite = ResearchWebsite::isOperatorCandidate($d->official_website_url);
            $hasPhone = ! empty($d->contact_phone);
            $hasEmail = ! empty($d->contact_email);
            $hasAmenities = ! empty($destAmenities);
            $hasAccessibility = ! empty($d->accessibility_notes);
            $hasPolicies = ! empty($d->policies);
            $hasTransport = ! empty($d->transportation_guidance);
            $hasAuthorizedPhoto = $destMedia->isNotEmpty();
            $isDisputed = $destVerifications->contains('status', 'disputed') || $d->verification_status === 'disputed';
            $isStale = $d->last_verified_at !== null && Carbon::parse($d->last_verified_at)->lt(now()->subDays(90));

            if ($d->publication_status === 'published') {
                $completeness['published']++;
                $categoryPublished[$d->category_slug] = ($categoryPublished[$d->category_slug] ?? 0) + 1;
                $cityPublished[$d->city_slug] = ($cityPublished[$d->city_slug] ?? 0) + 1;
            } elseif ($d->publication_status === 'draft') {
                $completeness['draft']++;
                $categoryDraft[$d->category_slug] = ($categoryDraft[$d->category_slug] ?? 0) + 1;
                $cityDraft[$d->city_slug] = ($cityDraft[$d->city_slug] ?? 0) + 1;
            } elseif ($d->publication_status === 'archived') {
                $completeness['archived']++;
                $categoryArchived[$d->category_slug] = ($categoryArchived[$d->category_slug] ?? 0) + 1;
            }

            if ($hasCoords) {
                $completeness['verified_coordinates']++;
            }
            if ($hasEstimates) {
                $completeness['estimated_pricing']++;
            }
            if ($hasPrices) {
                $completeness['confirmed_pricing']++;
            }
            if ($hasHours) {
                $completeness['confirmed_hours']++;
            }
            if ($hasWebsite) {
                $completeness['official_website']++;
            }
            if ($hasPhone) {
                $completeness['contact_phone']++;
            }
            if ($hasEmail) {
                $completeness['contact_email']++;
            }
            if ($hasAmenities) {
                $completeness['amenities_mapped']++;
            }
            if ($hasAccessibility) {
                $completeness['accessibility_notes']++;
            }
            if ($hasPolicies) {
                $completeness['visitor_policies']++;
            }
            if ($hasTransport) {
                $completeness['transportation_guidance']++;
            }
            if ($hasAuthorizedPhoto) {
                $completeness['authorized_photos']++;
            }
            if ($isDisputed) {
                $completeness['disputed_or_conflicting']++;
            }
            if ($isStale) {
                $completeness['stale_evidence']++;
            }

            $snapshotItems[] = [
                'id' => $d->id,
                'slug' => $d->slug,
                'official_name' => $d->official_name,
                'category' => $d->category_slug,
                'city' => $d->city_slug,
                'address' => $d->address_line,
                'coordinates' => $hasCoords ? ['lat' => (float) $d->latitude, 'lng' => (float) $d->longitude] : null,
                'publication_status' => $d->publication_status,
                'operating_status' => $d->operating_status,
                'verification_status' => $d->verification_status,
                'official_website_url' => $hasWebsite ? $d->official_website_url : null,
                'existing_source_urls' => $destSources,
            ];

            if ($d->publication_status === 'archived') {
                continue;
            }

            $missingFields = [];
            if (! $hasCoords) {
                $missingFields[] = 'coordinates';
            }
            if (! $hasPrices) {
                $missingFields[] = 'prices';
            }
            if (! $hasHours) {
                $missingFields[] = 'operating_hours';
            }
            if (! $hasWebsite) {
                $missingFields[] = 'official_website';
            }
            if (! $hasPhone) {
                $missingFields[] = 'contact_phone';
            }
            if (! $hasEmail) {
                $missingFields[] = 'contact_email';
            }
            if (! $hasAmenities) {
                $missingFields[] = 'amenities';
            }
            if (! $hasAccessibility) {
                $missingFields[] = 'accessibility_notes';
            }
            if (! $hasPolicies) {
                $missingFields[] = 'visitor_policies';
            }
            if (! $hasTransport) {
                $missingFields[] = 'transportation_guidance';
            }
            if (! $hasAuthorizedPhoto) {
                $missingFields[] = 'licensed_photography';
            }

            $blockers = [];
            if ($d->publication_status === 'draft') {
                $blockers[] = $d->operating_status === 'unconfirmed'
                    ? 'operating_status_unconfirmed'
                    : 'pending_verification';
            }
            if ($isDisputed) {
                $blockers[] = 'conflicting_or_disputed_evidence';
            }

            $priority = $isDisputed ? 'high' : ($d->publication_status === 'draft' ? 'high' : (! $hasAuthorizedPhoto || ! $hasCoords ? 'medium' : 'low'));

            $backlogItems[] = [
                'id' => $d->id,
                'slug' => $d->slug,
                'official_name' => $d->official_name,
                'category' => $d->category_slug,
                'city' => $d->city_slug,
                'address' => $d->address_line,
                'publication_status' => $d->publication_status,
                'operating_status' => $d->operating_status,
                'verified_fields' => [
                    'coordinates' => $hasCoords,
                    'prices' => $hasPrices,
                    'estimated_prices' => $hasEstimates,
                    'operating_hours' => $hasHours,
                    'official_website' => $hasWebsite,
                    'contact_phone' => $hasPhone,
                    'contact_email' => $hasEmail,
                    'amenities' => $destAmenities,
                    'accessibility_notes' => $hasAccessibility,
                    'visitor_policies' => $hasPolicies,
                    'transportation_guidance' => $hasTransport,
                    'authorized_photo_count' => $destMedia->count(),
                ],
                'existing_source_urls' => $destSources,
                'photo_licenses' => $destMedia->pluck('license_code')->filter()->unique()->values()->all(),
                'missing_applicable_fields' => $missingFields,
                'conflicting' => $isDisputed,
                'stale' => $isStale,
                'publication_blockers' => $blockers,
                'priority' => $priority,
                'recommended_campaign' => $isDisputed
                    ? 'R10'
                    : ($d->publication_status === 'draft'
                        ? (self::CATEGORY_CAMPAIGNS[$d->category_slug] ?? 'R10')
                        : (! $hasAuthorizedPhoto ? 'R09' : 'R10')),
                'latest_verification_note' => $destVerifications->first()?->evidence_notes,
            ];
        }

        $categoryGaps = [];
        foreach (self::CATEGORY_TARGETS as $slug => $target) {
            $pub = $categoryPublished[$slug] ?? 0;
            $categoryGaps[] = [
                'category' => $slug,
                'campaign_id' => self::CATEGORY_CAMPAIGNS[$slug] ?? null,
                'planning_target' => $target,
                'published' => $pub,
                'draft' => $categoryDraft[$slug] ?? 0,
                'archived' => $categoryArchived[$slug] ?? 0,
                'gap_to_target' => max(0, $target - $pub),
            ];
        }

        $geographicGaps = [];
        foreach (['davao-city', 'samal-island'] as $citySlug) {
            $geographicGaps[] = [
                'city' => $citySlug,
                'published' => $cityPublished[$citySlug] ?? 0,
                'draft' => $cityDraft[$citySlug] ?? 0,
            ];
        }

        $snapshotPayload = [
            'export_type' => 'catalog_snapshot',
            'schema_version' => '2.0',
            'generated_at' => $generatedAt,
            'excludes_sample_data' => true,
            'excludes_private_user_data' => true,
            'total_real_destinations' => count($snapshotItems),
            'destinations' => $snapshotItems,
        ];

        $backlogPayload = [
            'export_type' => 'research_backlog',
            'schema_version' => '2.0',
            'generated_at' => $generatedAt,
            'total_active_backlog_items' => count($backlogItems),
            'completeness_summary' => $completeness,
            'items' => $backlogItems,
        ];

        $gapsPayload = [
            'export_type' => 'coverage_gaps',
            'schema_version' => '2.0',
            'generated_at' => $generatedAt,
            'completeness_summary' => $completeness,
            'category_gaps' => $categoryGaps,
            'geographic_distribution' => $geographicGaps,
            'total_published' => $completeness['published'],
            'total_planning_target' => array_sum(self::CATEGORY_TARGETS),
        ];

        $flags = JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE;
        file_put_contents($outputDir.DIRECTORY_SEPARATOR.'catalog_snapshot.json', json_encode($snapshotPayload, $flags).PHP_EOL);
        file_put_contents($outputDir.DIRECTORY_SEPARATOR.'research_backlog.json', json_encode($backlogPayload, $flags).PHP_EOL);
        file_put_contents($outputDir.DIRECTORY_SEPARATOR.'coverage_gaps.json', json_encode($gapsPayload, $flags).PHP_EOL);

        $this->info("Exported catalog_snapshot.json ({$snapshotPayload['total_real_destinations']} real destinations)");
        $this->info("Exported research_backlog.json ({$backlogPayload['total_active_backlog_items']} active items)");
        $this->info("Exported coverage_gaps.json (published: {$completeness['published']} / target: ".array_sum(self::CATEGORY_TARGETS).')');

        return self::SUCCESS;
    }

    private function resolveOutputDir(string $input): string
    {
        if (preg_match('/^[A-Za-z]:\\\\|^\//', $input)) {
            return rtrim($input, '\\/');
        }

        return rtrim(base_path($input), '\\/');
    }
}
