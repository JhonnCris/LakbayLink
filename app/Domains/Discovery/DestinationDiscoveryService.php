<?php

namespace App\Domains\Discovery;

use App\Domains\Destinations\Models\Destination;
use App\Domains\Recommendation\PreferenceInterpreter;
use App\Domains\Recommendation\RecommendationEngine;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;

class DestinationDiscoveryService
{
    public function __construct(
        private readonly PreferenceInterpreter $interpreter,
        private readonly RecommendationEngine $engine,
    ) {}

    private function foodPattern(string $query): ?string
    {
        $allYouCanEat = '(?:eat[\s-]+all[\s-]+you[\s-]+can|all[\s-]+you[\s-]+can[\s-]+eat)';
        $unlimited = '(?:unli(?:mited)?|'.$allYouCanEat.')';
        if (preg_match('/\bwings\b/u', $query)) {
            return preg_match('/\b'.$unlimited.'\b/u', $query)
                ? '/\b(?:'.$unlimited.'[\s-]+(?:chicken[\s-]+)?wings|wings[\s-]+'.$unlimited.')\b/iu'
                : '/\bwings\b/iu';
        }

        $buffet = '/\b(?:buffets?|'.$allYouCanEat.')\b/iu';

        return preg_match($buffet, $query) ? $buffet : null;
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return array{
     *     destinations: LengthAwarePaginator<int, Destination>,
     *     has_published_catalog: bool,
     *     needs_confirmation: \Illuminate\Support\Collection<int, Destination>,
     *     intent: array<string, mixed>,
     *     active_filters: array<string, mixed>,
     *     map_markers: array<int, array<string, mixed>>,
     *     profile_used: string,
     *     is_curated_fallback: bool
     * }
     */
    public function search(array $filters = [], int $perPage = 9, int $page = 1): array
    {
        $rawQuery = trim((string) ($filters['q'] ?? ''));
        $intent = $this->interpreter->interpret($rawQuery);

        $catSlug = trim((string) ($filters['cat'] ?? ''));
        $areaSlug = trim((string) ($filters['area'] ?? ''));
        $budgetRaw = $filters['budget'] ?? '';
        $budgetMax = ($budgetRaw !== '' && is_numeric($budgetRaw)) ? (float) $budgetRaw : null;
        $atmosphereSlug = trim((string) ($filters['atmosphere'] ?? ''));
        $amenitySlugs = array_values(array_filter(
            is_array($filters['amenities'] ?? null) ? $filters['amenities'] : []
        ));
        $statusFilter = trim((string) ($filters['status'] ?? ''));

        // Retrieve ALL eligible published candidates (never rank arbitrary pagination slices!)
        $candidates = Destination::query()
            ->published()
            ->with([
                'city',
                'primaryCategory',
                ...($catSlug !== '' || $rawQuery !== '' ? ['categories'] : []),
                'media',
                'prices.unit',
                'amenities',
                'atmospheres',
                ...($rawQuery !== '' ? ['cuisines'] : []),
            ])
            ->get();

        $hasPublishedCatalog = $candidates->isNotEmpty();
        if ($rawQuery !== '') {
            $name = mb_strtolower($rawQuery);
            $nameMatches = $candidates->filter(fn (Destination $place): bool => mb_strtolower($place->official_name) === $name);
            if ($nameMatches->isEmpty() && str_contains($name, ' ') && ! in_array($name, ['davao city', 'samal island'], true)) {
                $nameMatches = $candidates->filter(fn (Destination $place): bool => mb_stripos($place->official_name, $name) !== false);
            }
            if ($nameMatches->isNotEmpty()) {
                // City and category words in an official name are not additional requirements.
                $candidates = $nameMatches;
                $intent = $this->interpreter->interpret('');
                $intent['raw_query'] = $rawQuery;
            } elseif ($pattern = $this->foodPattern($name)) {
                $candidates = $candidates->filter(fn (Destination $place): bool => $place->verification_status !== 'disputed'
                    && preg_match($pattern, $place->official_name.' '.$place->visitorSummary().' '.$place->visitorDescription()) === 1);
            } elseif (empty($intent['explicit']) && empty($intent['soft']) && empty($intent['exclusions']) && empty($intent['budget_detail'])) {
                $candidates = $candidates->filter(fn (Destination $place): bool => mb_stripos($place->official_name, $rawQuery) !== false
                    || (mb_strlen($name) >= 3 && $place->verification_status !== 'disputed'
                        && mb_stripos($place->visitorSummary().' '.$place->visitorDescription(), $rawQuery) !== false));
            }
        }

        $ranked = $this->engine->rank($candidates, $intent, [
            'cat' => $catSlug,
            'area' => $areaSlug,
            'budget' => $budgetMax,
            'atmosphere' => $atmosphereSlug,
            'amenities' => $amenitySlugs,
            'status' => $statusFilter,
        ]);

        /** @var \Illuminate\Support\Collection<int, Destination> $confirmed */
        $confirmed = $ranked['confirmed'];

        // Merge interpreted defaults for UI filter state reflection
        if ($catSlug === '') {
            $catItem = collect($intent['explicit'])->firstWhere('key', 'category');
            $catSlug = $catItem ? (string) $catItem['value'] : '';
        }
        if ($areaSlug === '') {
            $areaItem = collect($intent['explicit'])->firstWhere('key', 'area');
            $areaSlug = $areaItem ? (string) $areaItem['value'] : '';
        }
        if ($budgetMax === null && ! empty($intent['budget_detail'])) {
            $budgetMax = (float) $intent['budget_detail']['amount'];
        }
        foreach ($intent['explicit'] as $ex) {
            if ($ex['key'] === 'amenity' && ! in_array($ex['value'], $amenitySlugs, true)) {
                $amenitySlugs[] = (string) $ex['value'];
            }
        }

        $mapMarkers = $confirmed
            ->filter(fn (Destination $d) => $d->hasUsableCoordinates())
            ->take(50)
            ->map(fn (Destination $d) => [
                'id' => $d->id,
                'slug' => $d->slug,
                'name' => $d->official_name,
                'category' => $d->primaryCategory?->name,
                'location' => $d->city?->name,
                'price' => $d->formatted_price,
                'lat' => $d->latitude,
                'lng' => $d->longitude,
                'image' => $d->primary_image,
                'url' => route('destinations.show', $d->slug),
            ])
            ->values()
            ->all();

        $total = $confirmed->count();
        $slice = $confirmed->forPage($page, $perPage)->values();

        $paginator = new LengthAwarePaginator(
            $slice,
            $total,
            $perPage,
            $page,
            [
                'path' => request()->url(),
                'query' => $filters,
            ]
        );

        return [
            'destinations' => $paginator,
            'has_published_catalog' => $hasPublishedCatalog,
            'needs_confirmation' => $ranked['needs_confirmation'],
            'intent' => $intent,
            'active_filters' => [
                'q' => $rawQuery,
                'cat' => $catSlug,
                'area' => $areaSlug,
                'budget' => $budgetMax,
                'atmosphere' => $atmosphereSlug,
                'amenities' => $amenitySlugs,
                'status' => $statusFilter,
            ],
            'map_markers' => $mapMarkers,
            'profile_used' => $ranked['profile_used'],
            'is_curated_fallback' => $ranked['is_curated_fallback'],
        ];
    }

    public function findPublishedBySlug(string $slug): Destination
    {
        return Destination::query()
            ->published()
            ->with([
                'city',
                'primaryCategory',
                'categories',
                'media',
                'prices.unit',
                'amenities',
                'atmospheres',
                'cuisines',
                'operatingHours',
                'verificationRecords',
            ])
            ->where('slug', $slug)
            ->firstOrFail();
    }

    public function relatedFor(Destination $destination, int $limit = 3): Collection
    {
        return Destination::query()
            ->published()
            ->with(['city', 'primaryCategory', 'media', 'prices.unit'])
            ->where('id', '!=', $destination->id)
            ->where(function (Builder $q) use ($destination) {
                $q->where('primary_category_id', $destination->primary_category_id)
                    ->orWhere('city_id', $destination->city_id);
            })
            ->orderByRaw('CASE WHEN primary_category_id = ? THEN 0 ELSE 1 END', [$destination->primary_category_id])
            ->limit($limit)
            ->get();
    }

    /**
     * @param  array<int, string>  $slugs
     */
    public function findForComparison(array $slugs): Collection
    {
        $clean = array_slice(array_values(array_unique(array_filter($slugs))), 0, 3);
        if (empty($clean)) {
            return new Collection;
        }

        return Destination::query()
            ->published()
            ->with(['city', 'primaryCategory', 'categories', 'media', 'prices.unit', 'amenities', 'atmospheres'])
            ->whereIn('slug', $clean)
            ->get();
    }
}
