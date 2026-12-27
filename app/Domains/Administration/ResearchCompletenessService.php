<?php

namespace App\Domains\Administration;

use App\Domains\Destinations\ResearchWebsite;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class ResearchCompletenessService
{
    /** @var array<string, int> */
    public const CATEGORY_TARGETS = [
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
    public const CATEGORY_CAMPAIGNS = [
        'dining' => 'R01',
        'cafes' => 'R02',
        'beaches' => 'R03',
        'hotels' => 'R04',
        'stays' => 'R05',
        'nature' => 'R06',
        'culture' => 'R07',
        'recreation' => 'R08',
    ];

    /**
     * @return array<string, mixed>
     */
    public function buildDashboard(int $staleDays = 90): array
    {
        $destinations = DB::table('destinations')
            ->join('destination_categories', 'destinations.primary_category_id', '=', 'destination_categories.id')
            ->join('cities', 'destinations.city_id', '=', 'cities.id')
            ->where('destinations.is_sample_data', false)
            ->select([
                'destinations.id',
                'destinations.official_name',
                'destinations.latitude',
                'destinations.longitude',
                'destinations.contact_phone',
                'destinations.contact_email',
                'destinations.official_website_url',
                'destinations.accessibility_notes',
                'destinations.policies',
                'destinations.transportation_guidance',
                'destinations.publication_status',
                'destinations.verification_status',
                'destinations.operating_status',
                'destinations.last_verified_at',
                'destination_categories.slug as category_slug',
                'cities.slug as city_slug',
            ])
            ->get();

        $pricesByDest = DB::table('destination_prices')
            ->get(['destination_id', 'is_estimated', 'last_verified_at'])
            ->groupBy('destination_id');
        $hoursDestIds = DB::table('operating_hours')->distinct()->pluck('destination_id')->flip();
        $amenityDestIds = DB::table('destination_amenities')
            ->where('confirmation_status', 'confirmed_yes')
            ->distinct()
            ->pluck('destination_id')
            ->flip();
        $photoDestIds = DB::table('destination_media')
            ->where('is_illustrative', false)
            ->distinct()
            ->pluck('destination_id')
            ->flip();
        $disputedDestIds = DB::table('verification_records')
            ->where('status', 'disputed')
            ->distinct()
            ->pluck('destination_id')
            ->flip();

        $metrics = [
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
            'stale_threshold_days' => $staleDays,
            'source_observations' => DB::table('source_observations')->count(),
            'verification_records' => DB::table('verification_records')->count(),
            'pending_proposed_updates' => DB::table('proposed_updates')->where('status', 'pending')->count(),
            'pending_duplicates' => DB::table('duplicate_candidates')->where('status', 'pending')->count(),
        ];

        $categoryPublished = [];
        $categoryDraft = [];
        $categoryArchived = [];
        $cityStats = [
            'davao-city' => ['published' => 0, 'draft' => 0, 'archived' => 0],
            'samal-island' => ['published' => 0, 'draft' => 0, 'archived' => 0],
        ];
        $staleItems = [];
        $disputedItems = [];

        foreach ($destinations as $d) {
            $status = $d->publication_status;
            if ($status === 'published') {
                $metrics['published']++;
                $categoryPublished[$d->category_slug] = ($categoryPublished[$d->category_slug] ?? 0) + 1;
            } elseif ($status === 'draft' || $status === 'pending_review') {
                $metrics['draft']++;
                $categoryDraft[$d->category_slug] = ($categoryDraft[$d->category_slug] ?? 0) + 1;
            } elseif ($status === 'archived') {
                $metrics['archived']++;
                $categoryArchived[$d->category_slug] = ($categoryArchived[$d->category_slug] ?? 0) + 1;
            }

            if (isset($cityStats[$d->city_slug])) {
                $bucket = ($status === 'published') ? 'published' : (($status === 'archived') ? 'archived' : 'draft');
                $cityStats[$d->city_slug][$bucket]++;
            }

            $usable = $d->verification_status !== 'disputed';
            if ($usable && $d->latitude !== null && $d->longitude !== null) {
                $metrics['verified_coordinates']++;
            }
            $prices = $pricesByDest[$d->id] ?? collect();
            if ($usable && $prices->contains('is_estimated', true)) {
                $metrics['estimated_pricing']++;
            }
            if ($usable && $prices->where('is_estimated', false)->whereNotNull('last_verified_at')->isNotEmpty()) {
                $metrics['confirmed_pricing']++;
            }
            if ($usable && $hoursDestIds->has($d->id)) {
                $metrics['confirmed_hours']++;
            }
            if (ResearchWebsite::isOperatorCandidate($d->official_website_url)) {
                $metrics['official_website']++;
            }
            if (! empty($d->contact_phone)) {
                $metrics['contact_phone']++;
            }
            if (! empty($d->contact_email)) {
                $metrics['contact_email']++;
            }
            if ($amenityDestIds->has($d->id)) {
                $metrics['amenities_mapped']++;
            }
            if (! empty($d->accessibility_notes)) {
                $metrics['accessibility_notes']++;
            }
            if (! empty($d->policies)) {
                $metrics['visitor_policies']++;
            }
            if (! empty($d->transportation_guidance)) {
                $metrics['transportation_guidance']++;
            }
            if ($photoDestIds->has($d->id)) {
                $metrics['authorized_photos']++;
            }

            if ($disputedDestIds->has($d->id) || $d->verification_status === 'disputed') {
                $metrics['disputed_or_conflicting']++;
                $disputedItems[] = [
                    'id' => $d->id,
                    'official_name' => $d->official_name,
                    'publication_status' => $d->publication_status,
                    'category' => $d->category_slug,
                ];
            }

            if ($d->last_verified_at !== null && Carbon::parse($d->last_verified_at)->lt(now()->subDays($staleDays))) {
                $metrics['stale_evidence']++;
                $staleItems[] = [
                    'id' => $d->id,
                    'official_name' => $d->official_name,
                    'last_verified_at' => $d->last_verified_at,
                ];
            }
        }

        $categoryDistribution = [];
        foreach (self::CATEGORY_TARGETS as $slug => $target) {
            $pub = $categoryPublished[$slug] ?? 0;
            $categoryDistribution[] = [
                'slug' => $slug,
                'campaign_id' => self::CATEGORY_CAMPAIGNS[$slug],
                'target' => $target,
                'published' => $pub,
                'draft' => $categoryDraft[$slug] ?? 0,
                'archived' => $categoryArchived[$slug] ?? 0,
                'gap' => max(0, $target - $pub),
                'percent' => min(100, (int) round(($pub / $target) * 100)),
            ];
        }

        $storage = [
            'destinations_bytes' => $this->directorySizeBytes(public_path('images/destinations')),
            'collections_bytes' => $this->directorySizeBytes(public_path('images/collections')),
            'destinations_files' => $this->directoryFileCount(public_path('images/destinations')),
            'collections_files' => $this->directoryFileCount(public_path('images/collections')),
        ];

        return [
            'metrics' => $metrics,
            'categoryDistribution' => $categoryDistribution,
            'totalTarget' => array_sum(self::CATEGORY_TARGETS),
            'cityStats' => $cityStats,
            'disputedItems' => $disputedItems,
            'staleItems' => $staleItems,
            'storage' => $storage,
            'recentReports' => $this->loadRecentReports(),
            'exportsStatus' => $this->loadExportsStatus(),
        ];
    }

    private function directorySizeBytes(string $dir): int
    {
        if (! is_dir($dir)) {
            return 0;
        }
        $bytes = 0;
        foreach (glob($dir.DIRECTORY_SEPARATOR.'*') ?: [] as $file) {
            if (is_file($file)) {
                $bytes += (int) filesize($file);
            }
        }

        return $bytes;
    }

    private function directoryFileCount(string $dir): int
    {
        if (! is_dir($dir)) {
            return 0;
        }
        $count = 0;
        foreach (glob($dir.DIRECTORY_SEPARATOR.'*') ?: [] as $file) {
            if (is_file($file) && in_array(strtolower(pathinfo($file, PATHINFO_EXTENSION)), ['jpg', 'jpeg', 'png', 'webp'], true)) {
                $count++;
            }
        }

        return $count;
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function loadRecentReports(): array
    {
        $dir = base_path('research/reports');
        if (! is_dir($dir)) {
            return [];
        }

        $files = glob($dir.DIRECTORY_SEPARATOR.'*.json') ?: [];
        usort($files, fn (string $a, string $b): int => filemtime($b) <=> filemtime($a));

        $reports = [];
        foreach ($files as $file) {
            if (count($reports) === 8) {
                break;
            }
            $decoded = json_decode((string) file_get_contents($file), true);
            if (($decoded['dry_run'] ?? null) !== false || ! isset($decoded['dataset_file'], $decoded['processed'], $decoded['executed_at'])) {
                continue;
            }
            $reports[] = [
                'file' => basename($file),
                'dataset_file' => $decoded['dataset_file'] ?? basename($file),
                'campaign_id' => $decoded['campaign_id'] ?? 'unspecified',
                'processed' => (int) ($decoded['processed'] ?? 0),
                'inserted' => (int) ($decoded['inserted'] ?? 0),
                'published' => (int) ($decoded['published'] ?? 0),
                'withheld_draft' => (int) ($decoded['withheld_draft'] ?? 0),
                'conflicts_flagged' => (int) ($decoded['conflicts_flagged'] ?? 0),
                'media_manifest_items' => (int) ($decoded['media_manifest_items'] ?? 0),
                'executed_at' => $decoded['executed_at'] ?? null,
            ];
        }

        return $reports;
    }

    /**
     * @return list<array{name: string, exists: bool, size_kb: float|null, updated_at: string|null}>
     */
    private function loadExportsStatus(): array
    {
        $files = [
            'research/exports/catalog_snapshot.json',
            'research/exports/research_backlog.json',
            'research/exports/coverage_gaps.json',
            'research/schema/lakbaylink-research.schema.json',
        ];

        $out = [];
        foreach ($files as $rel) {
            $full = base_path($rel);
            $exists = is_file($full);
            $out[] = [
                'name' => $rel,
                'exists' => $exists,
                'size_kb' => $exists ? round(((int) filesize($full)) / 1024, 1) : null,
                'updated_at' => $exists ? date('Y-m-d H:i', (int) filemtime($full)) : null,
            ];
        }

        return $out;
    }
}
