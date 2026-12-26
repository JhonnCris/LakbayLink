<?php

namespace App\Domains\Discovery;

use App\Domains\Business\ListingPublisher;
use App\Domains\Destinations\Models\Amenity;
use App\Domains\Destinations\Models\AtmosphereAttribute;
use App\Domains\Destinations\Models\City;
use App\Domains\Destinations\Models\CuratedCollection;
use App\Domains\Destinations\Models\DestinationCategory;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class DiscoveryController extends Controller
{
    public function __construct(
        private readonly DestinationDiscoveryService $discovery,
    ) {}

    public function home(): View
    {
        $categories = DestinationCategory::query()
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->get();

        $cities = City::query()
            ->where('is_active', true)
            ->orderBy('name')
            ->get();

        $collections = CuratedCollection::query()
            ->where('is_published', true)
            ->orderBy('sort_order')
            ->get();

        return view('home', [
            'categories' => $categories,
            'cities' => $cities,
            'leadCollection' => $collections->firstWhere('placement', 'inspiration_lead'),
            'sideCollections' => $collections->where('placement', 'inspiration_side')->values(),
            'experienceCollections' => $collections->where('placement', 'experience')->values(),
        ]);
    }

    public function explore(Request $request): View|JsonResponse
    {
        $validated = $request->validate([
            'q' => ['nullable', 'string', 'max:200'],
            'cat' => ['nullable', 'string', 'max:80'],
            'area' => ['nullable', 'string', 'max:80'],
            'budget' => ['nullable', 'numeric', 'min:0', 'max:500000'],
            'atmosphere' => ['nullable', 'string', 'max:80'],
            'amenities' => ['nullable', 'array'],
            'amenities.*' => ['string', 'max:80'],
            'status' => ['nullable', 'string', 'max:32'],
        ]);

        $page = max(1, (int) $request->query('page', 1));
        $result = $this->discovery->search($validated, 9, $page);

        $viewData = [
            'destinations' => $result['destinations'],
            'hasPublishedCatalog' => $result['has_published_catalog'],
            'needsConfirmation' => $result['needs_confirmation'],
            'intent' => $result['intent'],
            'activeFilters' => $result['active_filters'],
            'mapMarkers' => $result['map_markers'],
            'isCuratedFallback' => $result['is_curated_fallback'],
        ];

        if ($request->boolean('partial') || $request->header('X-Lakbay-Partial') === '1') {
            $area = $result['active_filters']['area'] ?? '';
            $headingLocation = in_array($area, ['samal', 'samal-island'], true)
                ? 'Samal Island'
                : (in_array($area, ['davao', 'davao-city'], true) ? 'Davao City' : __('lakbay.explore.davao_and_samal'));
            $totalCount = $result['destinations']->total();

            return response()->json([
                'heading' => __('lakbay.explore.places_in', ['area' => $headingLocation]),
                'total_label' => $totalCount.' '.($totalCount === 1 ? __('lakbay.explore.destination_singular') : __('lakbay.explore.destination_plural')),
                'intent_html' => view('partials.explore-intent', $viewData)->render(),
                'results_html' => view('partials.explore-results', $viewData)->render(),
                'markers' => $result['map_markers'],
            ]);
        }

        return view('explore', $viewData + [
            'categories' => DestinationCategory::query()->where('is_active', true)->orderBy('sort_order')->get(),
            'cities' => City::query()->where('is_active', true)->orderBy('name')->get(),
            'amenities' => Amenity::query()->orderBy('name')->get(),
            'atmospheres' => AtmosphereAttribute::query()->orderBy('name')->get(),
            'categoryFilterMap' => [
                'cafes' => ['wifi', 'outlets', 'aircon'],
                'dining' => ['aircon', 'parking', 'accessible'],
                'beaches' => ['pool', 'cottages', 'beachfront'],
                'stays' => ['pool', 'parking', 'wifi', 'aircon'],
                'hotels' => ['wifi', 'aircon', 'parking', 'accessible'],
                'nature' => ['parking', 'accessible'],
            ],
        ]);
    }

    public function show(Request $request, string $slug): View
    {
        $destination = $this->discovery->findPublishedBySlug($slug);
        $request->attributes->set('viewed_destination', $destination->id);
        $related = $this->discovery->relatedFor($destination, 3);

        return view('destinations.show', [
            'destination' => $destination,
            'businessPhotos' => ListingPublisher::photos($destination->id),
            'licenses' => DB::table('media_licenses')
                ->whereIn('id', $destination->media->pluck('media_license_id')->filter()->unique())
                ->get(['id', 'name', 'license_url'])->keyBy('id'),
            'isSaved' => $request->user() !== null && DB::table('saved_destinations')
                ->where('user_id', $request->user()->id)
                ->where('destination_id', $destination->id)
                ->exists(),
            'related' => $related,
        ]);
    }

    public function preview(string $slug): JsonResponse
    {
        $destination = $this->discovery->findPublishedBySlug($slug);

        return response()->json([
            'slug' => $destination->slug,
            'name' => $destination->official_name,
            'category' => $destination->primaryCategory?->name,
            'location' => $destination->city?->name,
            'address' => $destination->address_line,
            'summary' => $destination->summary,
            'price' => $destination->formatted_price,
            'image' => $destination->primary_image,
            'is_sample_data' => $destination->is_sample_data,
            'amenities' => $destination->amenities->map(fn ($a) => [
                'name' => $a->name,
                'status' => $a->pivot->confirmation_status,
            ])->values(),
            'detail_url' => route('destinations.show', $destination->slug),
        ]);
    }

    public function compare(Request $request): View
    {
        $raw = (string) $request->query('items', '');
        $slugs = array_filter(array_map('trim', explode(',', $raw)));
        $destinations = $this->discovery->findForComparison($slugs);

        return view('compare', [
            'destinations' => $destinations,
        ]);
    }
}
