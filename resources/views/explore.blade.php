@extends('layouts.app')

@section('title', 'Explore Davao & Samal — LakbayLink')

@section('content')
<div
    x-data="{
        ...searchPreview(true),
        filtersOpen: false,
        compareSlugs: [],
        markers: @js($mapMarkers),
        query: @js($activeFilters['q']),
        headingText: @js(__('lakbay.explore.places_in', ['area' => in_array($activeFilters['area'], ['samal', 'samal-island'], true) ? 'Samal Island' : (in_array($activeFilters['area'], ['davao', 'davao-city'], true) ? 'Davao City' : __('lakbay.explore.davao_and_samal'))])),
        totalLabel: @js($destinations->total() . ' ' . ($destinations->total() === 1 ? __('lakbay.explore.destination_singular') : __('lakbay.explore.destination_plural'))),

        init() {
            const url = new URL(window.location.href);
            if (url.searchParams.has('partial') || url.searchParams.has('preview')) {
                url.searchParams.delete('partial');
                url.searchParams.delete('preview');
                window.history.replaceState({}, '', url);
            }
        },

        clearSearch() {
            this.scheduleSearch('');
            this.runSearch();
        },

        applyResults(data) {
            this.headingText = data.heading;
            this.totalLabel = data.total_label;
            this.markers = data.markers || [];
            document.getElementById('explore-intent-region').innerHTML = data.intent_html;
            document.getElementById('explore-results-region').innerHTML = data.results_html;
        },

        toggleCompare(slug) {
            if (this.compareSlugs.includes(slug)) {
                this.compareSlugs = this.compareSlugs.filter(s => s !== slug);
            } else if (this.compareSlugs.length < 3) {
                this.compareSlugs.push(slug);
            }
        },

        openResultsMap() {
            this.closePreview();
            this.$dispatch('open-map', { markers: this.markers });
        },
    }"
    @keydown.escape.window="filtersOpen = false;"
    class="pb-20"
>
    <!-- Unified Responsive Search & Contextual Filter Toolbar -->
    <section class="relative overflow-x-clip border-b border-border-subtle bg-canvas py-5" aria-label="Search and refine">
        <x-cartographic-bg variant="heading" />
        <div class="lakbay-container relative space-y-3">
            <div class="flex flex-wrap items-stretch gap-2.5">
                <form
                    action="{{ route('explore') }}"
                    method="get"
                    role="search"
                    @submit.prevent="closePreview(); runSearch()"
                    @click.outside="closePreview()"
                    class="relative flex min-h-11 min-w-0 flex-1 basis-[260px] items-center gap-2 rounded-lg border border-border-strong bg-surface px-3.5 focus-within:border-forest"
                >
                    <i class="ph ph-magnifying-glass text-base text-ink-muted shrink-0" aria-hidden="true"></i>
                    <input
                        type="text"
                        name="q"
                        x-model="query"
                        role="combobox"
                        aria-autocomplete="list"
                        aria-controls="place-previews"
                        :aria-expanded="previewOpen.toString()"
                        :aria-activedescendant="previewIndex >= 0 ? 'place-option-' + previewIndex : null"
                        @keydown.down.prevent="movePreview(1)"
                        @keydown.up.prevent="movePreview(-1)"
                        @keydown.enter="choosePreview($event)"
                        @keydown.escape="closePreview()"
                        @keydown.tab="closePreview()"
                        maxlength="200"
                        @input="scheduleSearch($event.target.value)"
                        @focus="previewOpen = query.trim().length >= 2 && (places.length || maps.length) > 0"
                        autocomplete="off"
                        aria-label="Search destinations"
                        placeholder="{{ __('lakbay.explore.search_placeholder') }}"
                        class="min-w-0 flex-1 bg-transparent py-2 text-sm text-ink placeholder:text-ink-muted/80 focus:outline-none"
                    >
                    @if ($activeFilters['cat']) <input type="hidden" name="cat" value="{{ $activeFilters['cat'] }}"> @endif
                    @if ($activeFilters['area']) <input type="hidden" name="area" value="{{ $activeFilters['area'] }}"> @endif
                    @if ($activeFilters['budget'] !== null) <input type="hidden" name="budget" value="{{ $activeFilters['budget'] }}"> @endif

                    <span x-show="isSearching" x-cloak class="inline-flex items-center text-xs text-forest" role="status" aria-label="Updating results">
                        <i class="ph ph-circle-notch animate-spin text-base" aria-hidden="true"></i>
                    </span>

                    <button
                        type="button"
                        x-show="query.length > 0 && !isSearching"
                        x-cloak
                        @click="clearSearch()"
                        aria-label="{{ __('lakbay.explore.clear_search') }}"
                        class="inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-md text-ink-muted hover:bg-canvas hover:text-ink cursor-pointer"
                    >
                        <i class="ph ph-x text-sm" aria-hidden="true"></i>
                    </button>
                    <x-place-previews />
                </form>

                <div class="relative flex flex-wrap items-stretch gap-2 shrink-0">
                    <button
                        type="button"
                        @click="filtersOpen = !filtersOpen"
                        :aria-expanded="filtersOpen.toString()"
                        aria-controls="contextual-filters"
                        class="inline-flex min-h-11 items-center gap-1.5 rounded-lg border border-border-strong bg-surface px-3.5 text-sm font-medium text-ink hover:border-forest cursor-pointer"
                    >
                        <i class="ph ph-sliders-horizontal text-base" aria-hidden="true"></i>
                        <span>{{ __('lakbay.explore.refine_results') }}</span>
                    </button>

                    <button
                        type="button"
                        @click="openResultsMap()"
                        aria-haspopup="dialog" :disabled="isSearching || searchFailed"
                        class="inline-flex min-h-11 items-center gap-1.5 rounded-lg border border-border-strong bg-surface px-3.5 text-sm font-medium text-ink hover:border-forest cursor-pointer"
                    >
                        <i class="ph ph-map-trifold text-base" aria-hidden="true"></i>
                        <span>{{ __('lakbay.explore.map_view') }}</span>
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
                        <input type="hidden" name="q" :value="query">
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

            <div id="explore-intent-region">
                @include('partials.explore-intent')
            </div>
        </div>
    </section>

    <!-- Results + Optional Map Split -->
    <div class="lakbay-container isolate py-7">
        <div class="mb-5 flex flex-wrap items-baseline justify-between gap-3">
            <h1 class="font-serif text-[clamp(1.65rem,2.6vw,2.1rem)] font-medium text-ink" x-text="headingText">
                Places in {{ in_array($activeFilters['area'], ['samal', 'samal-island'], true) ? 'Samal Island' : (in_array($activeFilters['area'], ['davao', 'davao-city'], true) ? 'Davao City' : 'Davao & Samal') }}
            </h1>
            <span class="text-sm text-ink-muted" x-text="totalLabel">
                {{ $destinations->total() }} {{ \Illuminate\Support\Str::plural('destination', $destinations->total()) }}
            </span>
        </div>

        <p role="alert" x-show="searchFailed && !previewOpen" x-cloak>{{ __('lakbay.explore.search_error') }}</p>
        <div id="explore-results-region">
            @include('partials.explore-results')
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
</div>
@endsection
