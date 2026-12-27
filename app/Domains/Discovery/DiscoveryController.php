<?php

namespace App\Domains\Discovery;

use App\Domains\Business\ListingPublisher;
use App\Domains\Destinations\Models\Amenity;
use App\Domains\Destinations\Models\AtmosphereAttribute;
use App\Domains\Destinations\Models\City;
use App\Domains\Destinations\Models\CuratedCollection;
use App\Domains\Destinations\Models\Destination;
use App\Domains\Destinations\Models\DestinationCategory;
use App\Domains\Shared\Security\SafeUrlValidator;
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

        $places = Destination::published()->where('is_sample_data', false)
            ->where('verification_status', '!=', 'disputed')
            ->with(['city', 'primaryCategory'])
            ->withWhereHas('media', fn ($query) => $query->where('is_illustrative', false)
                ->whereNotNull('media_license_id')->whereNotNull('attribution')->whereNotNull('source_url'))
            ->orderBy('id')->limit(32)->get()
            ->filter(fn (Destination $place) => is_file(public_path($place->media->firstOrFail()->file_path)));
        $byName = $places->keyBy('official_name');
        $hero = $byName->get('Hagimit Falls') ?? $places->first();
        $picks = static fn (array $names) => collect($names)->map(fn (string $name) => $byName->get($name))->filter();
        $featured = $picks(['Kadayawan Cultural Village', 'Paradise Island Park & Beach Resort',
            'Malagos Garden Resort & Chocolate Museum', 'Roxas Night Market'])
            ->concat($places)->reject(fn (Destination $place) => $place->is($hero))->unique('id')->take(4);
        $locations = $picks(["Jack's Ridge Resort and Restaurant", 'Kaputian Beach Park'])
            ->concat($places)->unique('city_id')->keyBy('city_id');
        $experiences = $picks(['Mount Puting Bato', 'Philippine Eagle Center', "People's Park Davao"])
            ->concat($places)->reject(fn (Destination $place) => $place->is($hero) || $featured->contains('id', $place->id))
            ->unique('id')->take(3);

        return view('home', [
            'hero' => $hero,
            'featured' => $featured,
            'locations' => $locations,
            'experiences' => $experiences,
            'categories' => $categories,
            'cities' => $cities,
            'collections' => $collections,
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

        $preview = $request->wantsJson() && $request->boolean('preview');
        $page = $preview ? 1 : max(1, (int) $request->query('page', 1));
        $result = $this->discovery->search($validated, $preview ? 5 : 9, $page);

        if ($request->wantsJson() && $request->boolean('map')) {
            return response()->json(['markers' => $result['map_markers']]);
        }

        $partial = $request->header('X-Lakbay-Partial') === '1'
            || ($request->wantsJson() && $request->boolean('partial'));

        $maps = [];
        $filters = $result['active_filters'];
        if ($result['destinations']->total() === 0 && mb_strlen($filters['q']) >= 2) {
            $areas = match ($filters['area']) {
                'samal', 'samal-island' => ['Samal Island'],
                'davao', 'davao-city' => ['Davao City'],
                default => ['Davao City', 'Samal Island'],
            };
            foreach ($areas as $area) {
                $maps[$area] = 'https://www.google.com/maps/search/?api=1&query='.rawurlencode($filters['q'].' '.$area.', Philippines');
            }
        }

        $places = [];
        if ($preview || $partial) {
            $places = $result['destinations']->getCollection()->take(5)->map(fn (Destination $place) => [
                'name' => $place->official_name,
                'location' => $place->address_line ?: $place->city?->name,
                'summary' => $place->verification_status === 'disputed' ? '' : $place->visitorSummary(),
                'url' => route('destinations.show', $place->slug, false),
            ]);

            if ($preview) {
                return response()->json(['places' => $places, 'maps' => $maps])->header('X-Robots-Tag', 'noindex');
            }
        }

        $viewData = [
            'searchFilters' => $validated,
            'maps' => $maps,
            'destinations' => $result['destinations'],
            'hasPublishedCatalog' => $result['has_published_catalog'],
            'needsConfirmation' => $result['needs_confirmation'],
            'intent' => $result['intent'],
            'activeFilters' => $result['active_filters'],
            'mapMarkers' => $result['map_markers'],
            'isCuratedFallback' => $result['is_curated_fallback'],
        ];

        if ($partial) {
            $area = $result['active_filters']['area'] ?? '';
            $headingLocation = in_array($area, ['samal', 'samal-island'], true)
                ? 'Samal Island'
                : (in_array($area, ['davao', 'davao-city'], true) ? 'Davao City' : __('lakbay.explore.davao_and_samal'));
            $totalCount = $result['destinations']->total();

            return response()->json([
                'places' => $places,
                'maps' => $maps,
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
        if ($request->user()?->hasVerifiedEmail() && ! $request->prefetch() && ! $request->isMethod('HEAD')) {
            $key = 'recent_places.'.$request->user()->id;
            $ids = $request->session()->get($key, []);
            $request->session()->put($key, array_slice(array_values(array_unique([$destination->id, ...$ids])), 0, 20));
        }
        $related = $this->discovery->relatedFor($destination, 3);

        return view('destinations.show', [
            'destination' => $destination,
            'sources' => $this->sources($destination),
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

    /** @return list<string> */
    private function sources(Destination $destination): array
    {
        return DB::table('source_observations')
            ->where('destination_id', $destination->id)->where('review_status', 'accepted')
            ->distinct()->pluck('source_url')->filter(fn ($url) => is_string($url)
                    && (new SafeUrlValidator)->isAllowed($url) && str_starts_with($url, 'https://')
                    && ! parse_url($url, PHP_URL_USER) && ! parse_url($url, PHP_URL_QUERY))->values()->all();
    }

    public function preview(string $slug): JsonResponse
    {
        $destination = $this->discovery->findPublishedBySlug($slug);

        $disputed = $destination->verification_status === 'disputed';
        $hours = [];
        $days = explode(',', __('business.days'));
        foreach ($destination->operatingHours as $row) {
            if ($row->is_closed || $row->is_24_hours || ($row->opens_at && $row->closes_at)) {
                $hours[] = trim($days[$row->day_of_week]).' '.($row->is_closed ? __('business.closed')
                    : ($row->is_24_hours ? '24h' : substr($row->opens_at, 0, 5).'–'.substr($row->closes_at, 0, 5)));
            }
        }
        $images = $destination->media->map(fn ($media) => [
            'src' => $media->displayUrl(), 'alt' => $media->alt_text ?: $destination->official_name,
            'credit' => $media->attribution,
        ])->filter(fn (array $image): bool => $image['src'] !== '')->values()->all();
        foreach (ListingPublisher::photos($destination->id) as $photo) {
            $images[] = [
                'src' => route('business.photo', $photo->id),
                'alt' => json_decode($photo->proposal)->caption ?? $destination->official_name,
                'credit' => null,
            ];
        }

        return response()->json([
            'point' => $destination->mapPoint(),
            'directions' => $destination->directionsUrl(),
            'description' => $disputed ? null : $destination->visitorDescription(),
            'google_place' => 'https://www.google.com/maps/search/?api=1&query='.rawurlencode($destination->mapSearchQuery()),
            'hours' => $disputed ? [] : $hours,
            'phone' => $disputed ? null : $destination->contact_phone,
            'email' => $disputed ? null : $destination->contact_email,
            'website' => $disputed ? null : $destination->safe_website_url,
            'sources' => $this->sources($destination),
            'photos' => $images,
            'cost' => $destination->primary_price?->amount_min_php,
            'slug' => $destination->slug,
            'name' => $destination->official_name,
            'category' => $destination->primaryCategory?->name,
            'location' => $destination->city?->name,
            'address' => $disputed ? null : $destination->address_line,
            'summary' => $disputed ? null : $destination->visitorSummary(),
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
