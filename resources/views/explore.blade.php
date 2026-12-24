@extends('layouts.app')

@section('title', 'Explore Davao & Samal — LakbayLink')

@section('content')
<div
    x-data="{
        filtersOpen: false,
        showMap: false,
        mapInitialized: false,
        previewOpen: false,
        previewLoading: false,
        preview: null,
        compareSlugs: [],
        markers: @js($mapMarkers),

        toggleCompare(slug) {
            if (this.compareSlugs.includes(slug)) {
                this.compareSlugs = this.compareSlugs.filter(s => s !== slug);
            } else if (this.compareSlugs.length < 3) {
                this.compareSlugs.push(slug);
            }
        },

        async openPreview(slug) {
            this.previewOpen = true;
            this.previewLoading = true;
            this.preview = null;
            try {
                const res = await fetch(`/api/destinations/${encodeURIComponent(slug)}/preview`, {
                    headers: { 'Accept': 'application/json' }
                });
                if (!res.ok) throw new Error('Failed to load preview');
                this.preview = await res.json();
            } catch (e) {
                this.preview = { error: true };
            } finally {
                this.previewLoading = false;
            }
        },

        closePreview() {
            this.previewOpen = false;
        },

        async toggleMap() {
            this.showMap = !this.showMap;
            if (this.showMap && !this.mapInitialized) {
                this.mapInitialized = true;
                await this.loadLeaflet();
            }
        },

        loadLeaflet() {
            return new Promise((resolve) => {
                if (window.L) {
                    this.initMap();
                    return resolve();
                }
                const link = document.createElement('link');
                link.rel = 'stylesheet';
                link.href = 'https://unpkg.com/leaflet@1.9.4/dist/leaflet.css';
                document.head.appendChild(link);

                const script = document.createElement('script');
                script.src = 'https://unpkg.com/leaflet@1.9.4/dist/leaflet.js';
                script.onload = () => { this.initMap(); resolve(); };
                script.onerror = () => resolve();
                document.head.appendChild(script);
            });
        },

        initMap() {
            const el = document.getElementById('lakbay-map');
            if (!el || !window.L) return;
            const map = window.L.map(el).setView([7.0731, 125.645], 11);
            window.L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                maxZoom: 18,
                attribution: '&copy; OpenStreetMap contributors'
            }).addTo(map);

            const bounds = [];
            this.markers.forEach((m) => {
                const marker = window.L.marker([m.lat, m.lng]).addTo(map);
                marker.bindPopup(`<strong>${m.name}</strong><br>${m.price}<br><a href='${m.url}'>View details</a>`);
                bounds.push([m.lat, m.lng]);
            });
            if (bounds.length > 0) {
                map.fitBounds(bounds, { padding: [30, 30], maxZoom: 14 });
            }
        }
    }"
    @keydown.escape.window="filtersOpen = false; closePreview();"
    class="pb-20"
>
    <!-- Search & Contextual Filter Bar -->
    <section class="border-b border-border-subtle bg-canvas py-5" aria-label="Search and refine">
        <div class="lakbay-container space-y-3">
            <div class="flex flex-wrap items-center gap-2.5">
                <form action="{{ route('explore') }}" method="get" role="search" class="flex min-w-0 flex-1 basis-[260px] items-center gap-2 rounded-lg border border-border-strong bg-surface p-1.5 pl-3.5 focus-within:border-forest">
                    <i class="ph ph-magnifying-glass text-lg text-ink-muted shrink-0" aria-hidden="true"></i>
                    <input
                        type="text"
                        name="q"
                        value="{{ $activeFilters['q'] }}"
                        autocomplete="off"
                        aria-label="Search destinations"
                        placeholder="Search places, budget, or mood (EN / Filipino / Bisaya)..."
                        class="min-w-0 flex-1 bg-transparent py-2 text-sm text-ink placeholder:text-ink-muted/80 focus:outline-none"
                    >
                    @if ($activeFilters['cat']) <input type="hidden" name="cat" value="{{ $activeFilters['cat'] }}"> @endif
                    @if ($activeFilters['area']) <input type="hidden" name="area" value="{{ $activeFilters['area'] }}"> @endif
                    @if ($activeFilters['budget'] !== null) <input type="hidden" name="budget" value="{{ $activeFilters['budget'] }}"> @endif
                    <button type="submit" class="inline-flex min-h-10 min-w-10 shrink-0 items-center justify-center gap-1.5 rounded-md bg-forest px-3.5 text-sm font-semibold text-white hover:bg-forest-hover cursor-pointer">
                        <span class="hidden sm:inline">Find places</span>
                        <i class="ph ph-arrow-right text-base" aria-hidden="true"></i>
                    </button>
                </form>

                <div class="relative flex items-center gap-2 shrink-0">
                    <button
                        type="button"
                        @click="filtersOpen = !filtersOpen"
                        :aria-expanded="filtersOpen.toString()"
                        aria-controls="contextual-filters"
                        class="inline-flex min-h-11 items-center gap-1.5 rounded-md border border-border-strong bg-surface px-3 text-sm font-medium text-ink hover:border-forest cursor-pointer"
                    >
                        <i class="ph ph-sliders-horizontal text-base" aria-hidden="true"></i>
                        <span>Refine results</span>
                    </button>

                    <button
                        type="button"
                        @click="toggleMap()"
                        :aria-pressed="showMap.toString()"
                        class="inline-flex min-h-11 items-center gap-1.5 rounded-md border border-border-subtle bg-surface px-3 text-sm font-medium text-ink hover:border-border-strong cursor-pointer"
                    >
                        <i class="ph ph-map-trifold text-base" aria-hidden="true"></i>
                        <span x-text="showMap ? 'Hide map' : 'Map view'">Map view</span>
                    </button>

                    <!-- Contextual Filter Popover (desktop) / Bottom Sheet (mobile) -->
                    <form
                        id="contextual-filters"
                        action="{{ route('explore') }}"
                        method="get"
                        x-show="filtersOpen"
                        x-cloak
                        @click.outside="filtersOpen = false"
                        class="composer-shadow fixed inset-x-0 bottom-0 z-50 max-h-[82vh] overflow-y-auto rounded-t-2xl border border-border-strong bg-surface p-5 sm:absolute sm:inset-x-auto sm:bottom-auto sm:right-0 sm:top-[calc(100%+8px)] sm:w-80 sm:rounded-lg"
                    >
                        <input type="hidden" name="q" value="{{ $activeFilters['q'] }}">
                        <div class="mb-4 flex items-center justify-between">
                            <h2 class="text-sm font-semibold text-ink">Refine results</h2>
                            <button type="button" @click="filtersOpen = false" class="text-xs font-medium text-ink-muted hover:text-ink cursor-pointer">Close</button>
                        </div>

                        <div class="space-y-4 text-sm">
                            <div>
                                <label for="filter-cat" class="mb-1 block text-xs font-semibold text-ink-muted">Category</label>
                                <select id="filter-cat" name="cat" class="min-h-10 w-full rounded-md border border-border-subtle bg-canvas px-3 text-sm">
                                    <option value="">All categories</option>
                                    @foreach ($categories as $cat)
                                        <option value="{{ $cat->slug }}" @selected($activeFilters['cat'] === $cat->slug)>{{ $cat->name }}</option>
                                    @endforeach
                                </select>
                            </div>

                            <div>
                                <label for="filter-area" class="mb-1 block text-xs font-semibold text-ink-muted">Location</label>
                                <select id="filter-area" name="area" class="min-h-10 w-full rounded-md border border-border-subtle bg-canvas px-3 text-sm">
                                    <option value="">Davao &amp; Samal</option>
                                    @foreach ($cities as $city)
                                        <option value="{{ $city->slug }}" @selected($activeFilters['area'] === $city->slug || ($activeFilters['area'] === 'samal' && $city->slug === 'samal-island') || ($activeFilters['area'] === 'davao' && $city->slug === 'davao-city'))>{{ $city->name }}</option>
                                    @endforeach
                                </select>
                            </div>

                            <div>
                                <label for="filter-budget" class="mb-1 block text-xs font-semibold text-ink-muted">Maximum price (PHP)</label>
                                <select id="filter-budget" name="budget" class="min-h-10 w-full rounded-md border border-border-subtle bg-canvas px-3 text-sm">
                                    <option value="">Any budget</option>
                                    <option value="300" @selected($activeFilters['budget'] == 300)>Under ₱300</option>
                                    <option value="500" @selected($activeFilters['budget'] == 500)>Under ₱500</option>
                                    <option value="1000" @selected($activeFilters['budget'] == 1000)>Under ₱1,000</option>
                                    <option value="2500" @selected($activeFilters['budget'] == 2500)>Under ₱2,500</option>
                                    <option value="5000" @selected($activeFilters['budget'] == 5000)>Under ₱5,000</option>
                                </select>
                            </div>

                            <div>
                                <label for="filter-vibe" class="mb-1 block text-xs font-semibold text-ink-muted">Atmosphere</label>
                                <select id="filter-vibe" name="atmosphere" class="min-h-10 w-full rounded-md border border-border-subtle bg-canvas px-3 text-sm">
                                    <option value="">Any atmosphere</option>
                                    @foreach ($atmospheres as $at)
                                        <option value="{{ $at->slug }}" @selected($activeFilters['atmosphere'] === $at->slug)>{{ $at->name }}</option>
                                    @endforeach
                                </select>
                            </div>

                            @php
                                $relevantAmenitySlugs = $categoryFilterMap[$activeFilters['cat']] ?? ['wifi', 'pool', 'parking', 'accessible'];
                            @endphp
                            <fieldset>
                                <legend class="mb-1.5 text-xs font-semibold text-ink-muted">Confirmed amenities</legend>
                                <div class="space-y-1.5">
                                    @foreach ($amenities->whereIn('slug', $relevantAmenitySlugs) as $am)
                                        <label class="flex items-center gap-2 text-xs text-ink">
                                            <input type="checkbox" name="amenities[]" value="{{ $am->slug }}" @checked(in_array($am->slug, $activeFilters['amenities'], true)) class="rounded border-border-strong text-forest">
                                            <span>{{ $am->name }}</span>
                                        </label>
                                    @endforeach
                                </div>
                            </fieldset>
                        </div>

                        <div class="mt-5 flex items-center justify-between gap-2 border-t border-border-subtle pt-3">
                            <a href="{{ route('explore') }}" class="text-xs font-semibold text-ink-muted hover:text-ink">Reset all</a>
                            <button type="submit" class="inline-flex min-h-10 items-center rounded-md bg-forest px-4 text-xs font-semibold text-white hover:bg-forest-hover cursor-pointer">Apply filters</button>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Recognized Explicit vs. Soft Preferences + Exclusions + Suggested Refinements -->
            @if (!empty($intent['explicit']) || !empty($intent['soft']) || !empty($intent['exclusions']) || !empty($intent['suggestions']) || $activeFilters['cat'] || $activeFilters['area'] || $activeFilters['budget'] !== null)
                <div class="flex flex-wrap items-center gap-2 text-xs" aria-live="polite">
                    @foreach ($intent['explicit'] as $chip)
                        <span class="inline-flex items-center gap-1 rounded-md border border-border-strong bg-surface px-2.5 py-1 font-semibold text-ink">
                            {{ $chip['label'] }}
                        </span>
                    @endforeach
                    @foreach ($intent['exclusions'] ?? [] as $chip)
                        <span class="inline-flex items-center gap-1 rounded-md border border-ink/30 bg-surface px-2.5 py-1 font-semibold text-ink">
                            <i class="ph ph-prohibit text-xs" aria-hidden="true"></i>
                            {{ $chip['label'] }}
                        </span>
                    @endforeach
                    @foreach ($intent['soft'] as $chip)
                        <span class="inline-flex items-center gap-1 rounded-md border border-border-subtle bg-surface-warm px-2.5 py-1 font-medium text-ink">
                            {{ $chip['label'] }}
                        </span>
                    @endforeach

                    @if (!empty($intent['suggestions']))
                        <span class="ml-1 text-ink-muted">Suggested refinements:</span>
                        @foreach ($intent['suggestions'] as $sug)
                            @php
                                $sugKey = $sug['key'] === 'category' ? 'cat' : ($sug['key'] === 'budget' ? 'budget' : 'area');
                                $sugParams = array_merge(request()->query(), [$sugKey => $sug['value']]);
                            @endphp
                            <a href="{{ route('explore', $sugParams) }}" class="rounded-md bg-forest-soft px-2.5 py-1 font-semibold text-forest-soft-ink hover:underline">
                                {{ $sug['label'] }}
                            </a>
                        @endforeach
                    @endif

                    <a href="{{ route('explore') }}" class="ml-auto text-xs font-medium text-ink-muted hover:text-ink">Clear all</a>
                </div>
            @endif
        </div>
    </section>

    <!-- Results + Optional Map Split -->
    <div class="lakbay-container py-7">
        <div class="mb-5 flex flex-wrap items-baseline justify-between gap-3">
            <h1 class="font-serif text-[clamp(1.65rem,2.6vw,2.1rem)] font-medium text-ink">
                Places in {{ in_array($activeFilters['area'], ['samal', 'samal-island'], true) ? 'Samal Island' : (in_array($activeFilters['area'], ['davao', 'davao-city'], true) ? 'Davao City' : 'Davao & Samal') }}
            </h1>
            <span class="text-sm text-ink-muted">
                {{ $destinations->total() }} {{ \Illuminate\Support\Str::plural('destination', $destinations->total()) }}
            </span>
        </div>

        <div class="grid gap-6" :class="showMap ? 'lg:grid-cols-[1.35fr_1fr] lg:items-start' : ''">
            <div>
                @if ($destinations->isEmpty())
                    <div class="rounded-lg border border-border-subtle bg-surface p-8 text-center">
                        <i class="ph ph-compass text-3xl text-ink-muted" aria-hidden="true"></i>
                        <h2 class="mt-2 font-serif text-xl font-medium text-ink">No matching destinations found</h2>
                        <p class="mx-auto mt-1 max-w-md text-sm text-ink-muted">
                            We kept your explicit requirements intact. Try adjusting your budget, category, or amenities to explore nearby options.
                        </p>
                        <a href="{{ route('explore') }}" class="mt-4 inline-flex min-h-11 items-center rounded-md bg-forest px-5 text-sm font-semibold text-white hover:bg-forest-hover">
                            Show all places
                        </a>
                    </div>
                @else
                    <div class="grid gap-5" :class="showMap ? 'sm:grid-cols-2' : 'sm:grid-cols-2 lg:grid-cols-3'">
                        @foreach ($destinations as $dest)
                            <article class="flex flex-col overflow-hidden rounded-lg border border-border-subtle bg-surface">
                                <a href="{{ route('destinations.show', $dest->slug) }}" class="block h-48 overflow-hidden bg-surface-warm">
                                    <img src="{{ $dest->primary_image }}" alt="{{ $dest->media->first()?->alt_text ?? $dest->official_name }}" loading="lazy" class="h-full w-full object-cover">
                                </a>
                                <div class="flex flex-1 flex-col justify-between gap-3 p-4">
                                    <div>
                                        <p class="text-xs font-medium text-ink-muted">
                                            {{ $dest->primaryCategory?->name }} · {{ $dest->city?->name }}
                                        </p>
                                        <h2 class="mt-1 font-serif text-xl font-medium leading-snug text-ink">
                                            <a href="{{ route('destinations.show', $dest->slug) }}" class="hover:text-forest">{{ $dest->official_name }}</a>
                                        </h2>
                                        <p class="mt-1.5 text-sm text-ink-muted">{{ $dest->summary }}</p>
                                    </div>

                                    <div class="space-y-2.5" x-data="{ whyOpen: false }">
                                        <div class="rounded-md bg-forest-soft px-2.5 py-1.5 text-xs font-medium text-forest-soft-ink">
                                            <div class="flex items-start justify-between gap-2">
                                                <span>{{ $dest->getAttribute('match_explanation') }}</span>
                                                @if (!empty($dest->getAttribute('why_details')))
                                                    <button
                                                        type="button"
                                                        @click="whyOpen = !whyOpen"
                                                        :aria-expanded="whyOpen.toString()"
                                                        class="shrink-0 font-semibold underline underline-offset-2 hover:text-ink cursor-pointer"
                                                    >
                                                        Why?
                                                    </button>
                                                @endif
                                            </div>
                                            <ul x-show="whyOpen" x-cloak class="mt-2 space-y-1 border-t border-forest/15 pt-1.5 text-[11px] font-normal text-ink">
                                                @foreach ($dest->getAttribute('why_details') ?? [] as $wd)
                                                    <li><strong>{{ $wd['dimension'] }}:</strong> {{ $wd['detail'] }}</li>
                                                @endforeach
                                            </ul>
                                        </div>
                                        <div class="flex items-center justify-between gap-2 border-t border-border-subtle pt-2.5 text-xs">
                                            <span class="font-semibold text-ink">{{ $dest->formatted_price }}</span>
                                            <div class="flex items-center gap-2">
                                                <button
                                                    type="button"
                                                    @click="toggleCompare(@js($dest->slug))"
                                                    class="inline-flex min-h-8 items-center gap-1 rounded px-1.5 font-medium cursor-pointer"
                                                    :class="compareSlugs.includes(@js($dest->slug)) ? 'text-forest bg-forest-soft' : 'text-ink-muted hover:text-ink'"
                                                >
                                                    <i class="ph ph-scales text-sm" aria-hidden="true"></i>
                                                    <span x-text="compareSlugs.includes(@js($dest->slug)) ? 'Added' : 'Compare'">Compare</span>
                                                </button>
                                                <button
                                                    type="button"
                                                    @click="openPreview(@js($dest->slug))"
                                                    class="inline-flex min-h-8 items-center font-semibold text-forest hover:underline cursor-pointer"
                                                >
                                                    Quick preview
                                                </button>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </article>
                        @endforeach
                    </div>

                    <div class="mt-8">
                        {{ $destinations->links() }}
                    </div>
                @endif

                <!-- Separately disclosed section for items where a mandatory requirement is UNKNOWN -->
                @if (isset($needsConfirmation) && $needsConfirmation->isNotEmpty())
                    <section class="mt-10 border-t border-border-subtle pt-7" aria-label="Places requiring confirmation">
                        <h2 class="font-serif text-xl font-medium text-ink">May fit — needs confirmation</h2>
                        <p class="mt-1 text-xs text-ink-muted">
                            These published places match your general search, but one or more of your required details is not yet confirmed.
                        </p>
                        <div class="mt-4 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                            @foreach ($needsConfirmation as $item)
                                <article class="flex flex-col justify-between rounded-lg border border-dashed border-border-strong bg-surface p-4">
                                    <div>
                                        <p class="text-xs text-ink-muted">{{ $item->primaryCategory?->name }} · {{ $item->city?->name }}</p>
                                        <h3 class="mt-0.5 font-serif text-lg font-medium text-ink">
                                            <a href="{{ route('destinations.show', $item->slug) }}" class="hover:text-forest">{{ $item->official_name }}</a>
                                        </h3>
                                        <ul class="mt-2 space-y-1 text-xs text-ink-muted">
                                            @foreach ($item->getAttribute('unconfirmed_requirements') ?? [] as $note)
                                                <li class="flex items-start gap-1.5">
                                                    <i class="ph ph-question mt-0.5 shrink-0" aria-hidden="true"></i>
                                                    <span>{{ $note }}</span>
                                                </li>
                                            @endforeach
                                        </ul>
                                    </div>
                                    <div class="mt-3 flex items-center justify-between border-t border-border-subtle pt-2.5 text-xs">
                                        <span class="font-semibold text-ink">{{ $item->formatted_price }}</span>
                                        <a href="{{ route('destinations.show', $item->slug) }}" class="font-semibold text-forest hover:underline">View details</a>
                                    </div>
                                </article>
                            @endforeach
                        </div>
                    </section>
                @endif
            </div>

            <!-- Lazy-loaded Optional Leaflet Map -->
            <aside x-show="showMap" x-cloak class="rounded-lg border border-border-subtle bg-surface p-3 lg:sticky lg:top-6" aria-label="Interactive map view">
                <div class="mb-2 flex items-center justify-between px-1">
                    <span class="text-xs font-semibold text-ink">Map view · {{ count($mapMarkers) }} mapped places</span>
                    <button type="button" @click="showMap = false" class="text-xs font-medium text-ink-muted hover:text-ink cursor-pointer">Hide</button>
                </div>
                <div id="lakbay-map" class="h-[380px] w-full rounded-md bg-surface-warm"></div>
                <p class="mt-2 px-1 text-[11px] text-ink-muted">Map tiles © OpenStreetMap contributors. Marker coordinates are sample locations.</p>
            </aside>
        </div>
    </div>

    <!-- Contextual Comparison Dock (shown ONLY when 1+ destination is selected) -->
    <div
        x-show="compareSlugs.length > 0"
        x-cloak
        class="composer-shadow fixed inset-x-4 bottom-4 z-40 mx-auto flex max-w-lg items-center justify-between gap-4 rounded-lg border border-border-strong bg-surface px-4 py-3"
        role="region"
        aria-label="Destination comparison dock"
    >
        <div class="text-sm">
            <strong x-text="compareSlugs.length"></strong>
            <span class="text-ink-muted">of 3 selected for comparison</span>
        </div>
        <div class="flex items-center gap-2">
            <button type="button" @click="compareSlugs = []" class="text-xs font-medium text-ink-muted hover:text-ink cursor-pointer">Clear</button>
            <a
                :href="`/compare?items=${compareSlugs.join(',')}`"
                class="inline-flex min-h-9 items-center rounded-md bg-forest px-3.5 text-xs font-semibold text-white hover:bg-forest-hover"
            >
                Compare now
            </a>
        </div>
    </div>

    <!-- Accessible Quick Preview Dialog (desktop) / Bottom Sheet (mobile) -->
    <div
        x-show="previewOpen"
        x-cloak
        class="fixed inset-0 z-50 flex items-end justify-center bg-ink/45 p-0 sm:items-center sm:p-5"
        role="dialog"
        aria-modal="true"
        aria-label="Destination quick preview"
        @click.self="closePreview()"
    >
        <div class="composer-shadow w-full max-w-lg overflow-hidden rounded-t-2xl border border-border-subtle bg-surface sm:rounded-lg">
            <template x-if="previewLoading">
                <div class="p-8 text-center text-sm text-ink-muted">Loading destination preview…</div>
            </template>

            <template x-if="!previewLoading && preview && preview.error">
                <div class="p-6 text-center">
                    <p class="text-sm text-ink">Unable to load this preview right now.</p>
                    <button type="button" @click="closePreview()" class="mt-3 rounded-md border border-border-subtle px-4 py-2 text-xs font-medium cursor-pointer">Close</button>
                </div>
            </template>

            <template x-if="!previewLoading && preview && !preview.error">
                <div>
                    <img :src="preview.image" :alt="preview.name" class="h-52 w-full object-cover">
                    <div class="p-5 space-y-3">
                        <div>
                            <p class="text-xs font-medium text-ink-muted" x-text="`${preview.category} · ${preview.location}`"></p>
                            <h2 class="mt-0.5 font-serif text-2xl font-medium text-ink" x-text="preview.name"></h2>
                        </div>
                        <p class="text-sm text-ink-muted" x-text="preview.summary"></p>
                        <p class="text-sm font-semibold text-ink" x-text="preview.price"></p>
                        <div class="flex flex-wrap gap-1.5" x-show="preview.amenities && preview.amenities.length > 0">
                            <template x-for="am in preview.amenities" :key="am.name">
                                <span
                                    class="rounded-md px-2 py-0.5 text-xs"
                                    :class="am.status === 'confirmed_yes' ? 'bg-forest-soft text-forest-soft-ink font-medium' : 'bg-surface-warm text-ink-muted'"
                                    x-text="am.status === 'confirmed_yes' ? am.name : `${am.name} (${am.status === 'confirmed_no' ? 'unavailable' : 'unconfirmed'})`"
                                ></span>
                            </template>
                        </div>
                        <div class="flex items-center justify-end gap-2 border-t border-border-subtle pt-3">
                            <button type="button" @click="closePreview()" class="inline-flex min-h-10 items-center rounded-md border border-border-subtle px-3.5 text-xs font-medium text-ink-muted hover:text-ink cursor-pointer">Close</button>
                            <a :href="preview.detail_url" class="inline-flex min-h-10 items-center rounded-md bg-forest px-4 text-xs font-semibold text-white hover:bg-forest-hover">View full details</a>
                        </div>
                    </div>
                </div>
            </template>
        </div>
    </div>
</div>
@endsection
