<?php

namespace App\Domains\Administration;

use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * First-party, privacy-conscious visitor analytics & tourism demand intelligence.
 *
 * - Never stores raw IP addresses, passwords, tokens, MFA codes, or private trip notes.
 * - Uses HMAC-SHA256 visitor hashes derived from an anonymous first-party cookie.
 * - Excludes `/admin/*`, `/up`, health checks, automated tests, and identifiable bots.
 * - Stores timestamps consistently and reports in `Asia/Manila`.
 */
class VisitorAnalyticsService
{
    public const REPORTING_TIMEZONE = 'Asia/Manila';

    public const BOT_PATTERN = '/(bot|crawl|spider|slurp|mediapartners|headlesschrome|playwright|lighthouse|curl|wget|python-requests|go-http-client|uptime|pingdom)/i';

    public function isExcludedRequest(Request $request): bool
    {
        if (! $request->isMethod('GET')) {
            return true;
        }

        $path = '/'.ltrim($request->path(), '/');
        foreach ([
            '/admin',
            '/business',
            '/listing-photos/',
            '/up',
            '/api/',
            '/build/',
            '/images/',
            '/favicon',
            '/robots.txt',
            '/login',
            '/register',
            '/logout',
            '/forgot-password',
            '/reset-password',
            '/email/verify',
            '/account',
            '/shared/',
        ] as $prefix) {
            if (str_starts_with($path, $prefix)) {
                return true;
            }
        }

        $ua = (string) $request->userAgent();
        if ($ua === '' || preg_match(self::BOT_PATTERN, $ua)) {
            return true;
        }

        return false;
    }

    public function sanitizeSearchQuery(?string $query): ?string
    {
        if ($query === null) {
            return null;
        }

        $clean = trim(strip_tags($query));
        if ($clean === '') {
            return null;
        }

        // Scrub emails, phone numbers, and long numeric tokens to prevent PII capture
        $clean = preg_replace('/[A-Za-z0-9._%+-]+@[A-Za-z0-9.-]+\.[A-Za-z]{2,}/', '[redacted-email]', $clean) ?? $clean;
        $clean = preg_replace('/(?:\+?\d[\d\s\-()]{6,}\d)/', '[redacted-number]', $clean) ?? $clean;

        return Str::limit(mb_substr($clean, 0, 140), 140, '');
    }

    public function detectDeviceCategory(string $ua): string
    {
        $lower = strtolower($ua);
        if (str_contains($lower, 'ipad') || str_contains($lower, 'tablet')) {
            return 'tablet';
        }
        if (str_contains($lower, 'mobile') || str_contains($lower, 'android') || str_contains($lower, 'iphone')) {
            return 'mobile';
        }

        return $ua !== '' ? 'desktop' : 'unknown';
    }

    public function detectBrowserCategory(string $ua): string
    {
        return match (true) {
            str_contains($ua, 'Edg/') => 'Edge',
            str_contains($ua, 'Chrome/') => 'Chrome',
            str_contains($ua, 'Firefox/') => 'Firefox',
            str_contains($ua, 'Safari/') && ! str_contains($ua, 'Chrome/') => 'Safari',
            str_contains($ua, 'OPR/') || str_contains($ua, 'Opera') => 'Opera',
            default => 'Other',
        };
    }

    /**
     * Record a lightweight page-view event (returns the visitor cookie token to persist if new).
     */
    public function recordPageView(Request $request, ?int $destinationId = null, ?string $categorySlug = null, ?string $locationSlug = null): ?string
    {
        if ($this->isExcludedRequest($request)) {
            return null;
        }

        $now = now();
        $cookieName = 'll_vid';
        $rawToken = (string) $request->cookie($cookieName, '');
        $isNewCookie = $rawToken === '' || strlen($rawToken) < 16;
        if ($isNewCookie) {
            $rawToken = Str::random(32);
        }

        $visitorHash = hash_hmac('sha256', $rawToken, (string) config('app.key', 'lakbaylink'));
        $isReturning = ! $isNewCookie && DB::table('analytics_sessions')
            ->where('visitor_hash', $visitorHash)
            ->where('started_at', '<', $now->copy()->subMinutes(30))
            ->exists();

        $sessionToken = hash_hmac('sha256', $visitorHash.':'.$now->format('Y-m-d-H'), (string) config('app.key', 'lakbaylink'));
        $session = DB::table('analytics_sessions')->where('session_token', $sessionToken)->first();

        $ua = (string) $request->userAgent();
        $referrerHost = null;
        $ref = (string) $request->headers->get('referer', '');
        if ($ref !== '') {
            $parsedHost = parse_url($ref, PHP_URL_HOST);
            $ownHost = $request->getHost();
            if (is_string($parsedHost) && strtolower($parsedHost) !== strtolower($ownHost)) {
                $referrerHost = Str::limit(strtolower($parsedHost), 120, '');
            }
        }

        $userId = $request->user()?->id;

        if (! $session) {
            $sessionId = DB::table('analytics_sessions')->insertGetId([
                'session_token' => $sessionToken,
                'visitor_hash' => $visitorHash,
                'user_id' => $userId,
                'device_category' => $this->detectDeviceCategory($ua),
                'browser_category' => $this->detectBrowserCategory($ua),
                'referrer_host' => $referrerHost,
                'is_returning' => $isReturning,
                'started_at' => $now,
                'last_seen_at' => $now,
                'duration_seconds' => null,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        } else {
            $sessionId = $session->id;
            $duration = max(0, (int) CarbonImmutable::parse($session->started_at)->diffInSeconds($now));
            DB::table('analytics_sessions')->where('id', $sessionId)->update([
                'user_id' => $session->user_id ?? $userId,
                'last_seen_at' => $now,
                'duration_seconds' => $duration > 0 ? $duration : null,
                'updated_at' => $now,
            ]);
        }

        $path = Str::limit('/'.ltrim($request->path(), '/'), 255, '');
        DB::table('analytics_events')->insert([
            'analytics_session_id' => $sessionId,
            'user_id' => $userId,
            'event_type' => $destinationId ? 'destination_view' : 'page_view',
            'path' => $path,
            'destination_id' => $destinationId,
            'category_slug' => $categorySlug,
            'location_slug' => $locationSlug,
            'search_query' => null,
            'result_count' => null,
            'metadata' => null,
            'occurred_at' => $now,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        return $isNewCookie ? $rawToken : null;
    }

    /**
     * Record a domain event (search, zero-result search, recommendation, compare, save, trip_create, registration, email).
     *
     * @param  array<string, mixed>  $metadata
     */
    public function recordEvent(
        string $eventType,
        ?int $userId = null,
        ?int $destinationId = null,
        ?string $categorySlug = null,
        ?string $locationSlug = null,
        ?string $searchQuery = null,
        ?int $resultCount = null,
        array $metadata = [],
    ): void {
        DB::table('analytics_events')->insert([
            'analytics_session_id' => null,
            'user_id' => $userId,
            'event_type' => Str::limit($eventType, 40, ''),
            'path' => null,
            'destination_id' => $destinationId,
            'category_slug' => $categorySlug ? Str::limit($categorySlug, 64, '') : null,
            'location_slug' => $locationSlug ? Str::limit($locationSlug, 64, '') : null,
            'search_query' => $this->sanitizeSearchQuery($searchQuery),
            'result_count' => $resultCount,
            'metadata' => $metadata !== [] ? json_encode($metadata) : null,
            'occurred_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    /**
     * Resolve a reporting range in `Asia/Manila` timezone.
     *
     * @return array{preset: string, label: string, start: CarbonImmutable, end: CarbonImmutable, is_incomplete: bool}
     */
    public function resolveDateRange(string $preset, ?string $from = null, ?string $to = null): array
    {
        $now = CarbonImmutable::now(self::REPORTING_TIMEZONE);

        return match ($preset) {
            'yesterday' => [
                'preset' => 'yesterday',
                'label' => 'Yesterday',
                'start' => $now->subDay()->startOfDay()->utc(),
                'end' => $now->subDay()->endOfDay()->utc(),
                'is_incomplete' => false,
            ],
            '7d' => [
                'preset' => '7d',
                'label' => 'Last 7 days',
                'start' => $now->subDays(6)->startOfDay()->utc(),
                'end' => $now->endOfDay()->utc(),
                'is_incomplete' => true,
            ],
            '30d' => [
                'preset' => '30d',
                'label' => 'Last 30 days',
                'start' => $now->subDays(29)->startOfDay()->utc(),
                'end' => $now->endOfDay()->utc(),
                'is_incomplete' => true,
            ],
            'this_month' => [
                'preset' => 'this_month',
                'label' => 'Current month',
                'start' => $now->startOfMonth()->utc(),
                'end' => $now->endOfDay()->utc(),
                'is_incomplete' => true,
            ],
            'last_month' => [
                'preset' => 'last_month',
                'label' => 'Previous month',
                'start' => $now->subMonthNoOverflow()->startOfMonth()->utc(),
                'end' => $now->subMonthNoOverflow()->endOfMonth()->utc(),
                'is_incomplete' => false,
            ],
            'custom' => [
                'preset' => 'custom',
                'label' => 'Custom range',
                'start' => ($from ? CarbonImmutable::parse($from, self::REPORTING_TIMEZONE) : $now->subDays(6))->startOfDay()->utc(),
                'end' => ($to ? CarbonImmutable::parse($to, self::REPORTING_TIMEZONE) : $now)->endOfDay()->utc(),
                'is_incomplete' => ($to ? CarbonImmutable::parse($to, self::REPORTING_TIMEZONE)->endOfDay() : $now)->greaterThanOrEqualTo($now->startOfDay()),
            ],
            default => [
                'preset' => 'today',
                'label' => 'Today',
                'start' => $now->startOfDay()->utc(),
                'end' => $now->endOfDay()->utc(),
                'is_incomplete' => true,
            ],
        };
    }

    /**
     * Build the full aggregated analytics report for the admin dashboard.
     *
     * @return array<string, mixed>
     */
    public function buildReport(string $preset = '7d', ?string $from = null, ?string $to = null): array
    {
        $range = $this->resolveDateRange($preset, $from, $to);
        $start = $range['start'];
        $end = $range['end'];

        $pageViews = DB::table('analytics_events')
            ->whereIn('event_type', ['page_view', 'destination_view'])
            ->whereBetween('occurred_at', [$start, $end])
            ->count();

        $sessionsQuery = DB::table('analytics_sessions')->whereBetween('started_at', [$start, $end]);
        $sessions = (clone $sessionsQuery)->count();
        $uniqueVisitors = (clone $sessionsQuery)->distinct()->count('visitor_hash');
        $returningVisitors = (clone $sessionsQuery)->where('is_returning', true)->distinct()->count('visitor_hash');
        $avgDuration = (clone $sessionsQuery)->whereNotNull('duration_seconds')->avg('duration_seconds');

        $eventCounts = DB::table('analytics_events')
            ->whereBetween('occurred_at', [$start, $end])
            ->select('event_type', DB::raw('count(*) as total'))
            ->groupBy('event_type')
            ->pluck('total', 'event_type')
            ->toArray();

        $topPages = DB::table('analytics_events')
            ->whereIn('event_type', ['page_view', 'destination_view'])
            ->whereNotNull('path')
            ->whereBetween('occurred_at', [$start, $end])
            ->select('path', DB::raw('count(*) as views'))
            ->groupBy('path')
            ->orderByDesc('views')
            ->limit(10)
            ->get();

        $topDestinations = DB::table('analytics_events')
            ->join('destinations', 'destinations.id', '=', 'analytics_events.destination_id')
            ->where('analytics_events.event_type', 'destination_view')
            ->whereBetween('analytics_events.occurred_at', [$start, $end])
            ->select('destinations.official_name', 'destinations.slug', DB::raw('count(*) as views'))
            ->groupBy('destinations.id', 'destinations.official_name', 'destinations.slug')
            ->orderByDesc('views')
            ->limit(10)
            ->get();

        $topCategories = DB::table('analytics_events')
            ->whereNotNull('category_slug')
            ->whereBetween('occurred_at', [$start, $end])
            ->select('category_slug', DB::raw('count(*) as total'))
            ->groupBy('category_slug')
            ->orderByDesc('total')
            ->limit(8)
            ->get();

        $zeroResultSearches = DB::table('analytics_events')
            ->where('event_type', 'search_zero_results')
            ->whereNotNull('search_query')
            ->whereBetween('occurred_at', [$start, $end])
            ->select('search_query', DB::raw('count(*) as total'))
            ->groupBy('search_query')
            ->orderByDesc('total')
            ->limit(10)
            ->get();

        $devices = DB::table('analytics_sessions')
            ->whereBetween('started_at', [$start, $end])
            ->select('device_category', DB::raw('count(*) as total'))
            ->groupBy('device_category')
            ->orderByDesc('total')
            ->get();

        $browsers = DB::table('analytics_sessions')
            ->whereBetween('started_at', [$start, $end])
            ->select('browser_category', DB::raw('count(*) as total'))
            ->groupBy('browser_category')
            ->orderByDesc('total')
            ->limit(6)
            ->get();

        $referrers = DB::table('analytics_sessions')
            ->whereNotNull('referrer_host')
            ->whereBetween('started_at', [$start, $end])
            ->select('referrer_host', DB::raw('count(*) as total'))
            ->groupBy('referrer_host')
            ->orderByDesc('total')
            ->limit(8)
            ->get();

        $totalUsers = DB::table('users')->count();
        $newRegistrations = DB::table('users')->whereBetween('created_at', [$start, $end])->count();
        $activeAuthUsers = DB::table('analytics_sessions')
            ->whereNotNull('user_id')
            ->whereBetween('last_seen_at', [$start, $end])
            ->distinct()
            ->count('user_id');

        // Tourism demand intelligence suggestions grounded in actual data
        $suggestions = [];
        foreach ($zeroResultSearches->take(3) as $zr) {
            $suggestions[] = "Zero-result search \"{$zr->search_query}\" ({$zr->total}×) — consider researching matching destinations.";
        }
        $staleCount = DB::table('destinations')
            ->where('publication_status', 'published')
            ->where('verification_status', 'stale')
            ->count();
        if ($staleCount > 0) {
            $suggestions[] = "{$staleCount} published destination(s) are marked stale (>90 days) and need re-verification.";
        }
        $draftCount = DB::table('destinations')
            ->where('publication_status', 'draft')
            ->where('is_sample_data', false)
            ->count();
        if ($draftCount > 0) {
            $suggestions[] = "{$draftCount} researched destination candidate(s) await review in /admin/queue.";
        }

        return [
            'range' => $range,
            'timezone' => self::REPORTING_TIMEZONE,
            'metrics' => [
                'page_views' => $pageViews,
                'unique_visitors_est' => $uniqueVisitors,
                'sessions' => $sessions,
                'returning_visitors_est' => $returningVisitors,
                'new_visitors_est' => max(0, $uniqueVisitors - $returningVisitors),
                'avg_session_seconds' => $avgDuration !== null ? (int) round($avgDuration) : null,
                'total_users' => $totalUsers,
                'new_registrations' => $newRegistrations,
                'active_auth_users' => $activeAuthUsers,
                'destination_views' => (int) ($eventCounts['destination_view'] ?? 0),
                'searches' => (int) ($eventCounts['search'] ?? 0),
                'zero_result_searches' => (int) ($eventCounts['search_zero_results'] ?? 0),
                'recommendations' => (int) ($eventCounts['recommendation'] ?? 0),
                'comparisons' => (int) ($eventCounts['compare'] ?? 0),
                'saves' => (int) ($eventCounts['save'] ?? 0),
                'trips_created' => (int) ($eventCounts['trip_create'] ?? 0),
            ],
            'top_pages' => $topPages,
            'top_destinations' => $topDestinations,
            'top_categories' => $topCategories,
            'zero_result_searches' => $zeroResultSearches,
            'devices' => $devices,
            'browsers' => $browsers,
            'referrers' => $referrers,
            'demand_suggestions' => $suggestions,
        ];
    }

    /**
     * Delete raw analytics records older than retention days.
     */
    public function pruneExpired(int $retentionDays = 90): array
    {
        $cutoff = now()->subDays(max(7, $retentionDays));
        $eventsDeleted = DB::table('analytics_events')->where('occurred_at', '<', $cutoff)->delete();
        $sessionsDeleted = DB::table('analytics_sessions')->where('last_seen_at', '<', $cutoff)->delete();

        return ['events_deleted' => $eventsDeleted, 'sessions_deleted' => $sessionsDeleted, 'cutoff' => $cutoff->toIso8601String()];
    }
}
