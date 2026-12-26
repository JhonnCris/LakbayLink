@props(['cities' => []])
@php($initialArea = in_array(request('area'), ['davao-city', 'samal-island'], true) ? request('area') : '')
<div
    x-data="discoveryComposer(@js($initialArea))"
    @keydown.escape.window="closePanel()"
    @click.outside="closePanel()"
    class="relative z-20 text-ink"
>
    <form action="{{ url('/explore') }}" method="get" role="search" class="flex flex-wrap items-center gap-2 rounded-xl border border-border-strong bg-surface p-2 pl-4 focus-within:border-forest transition-colors">
        <i class="ph ph-magnifying-glass text-lg text-ink-muted shrink-0" aria-hidden="true"></i>
        <input
            maxlength="200" type="search"
            name="q"
            x-model="query"
            @focus="openPanel()"
            @click="openPanel()"
            autocomplete="off"
            aria-label="{{ __('lakbay.home.search_placeholder') }}"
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
            @input="open = false; scheduleSearch($event.target.value)"
            placeholder="{{ __('lakbay.home.search_placeholder') }}"
            class="min-w-0 flex-1 bg-transparent py-2 text-[0.96rem] text-ink placeholder:text-ink-muted/80 focus:outline-none"
        >
        @if(count($cities))
            <label class="order-last flex min-h-11 w-full items-center gap-2 border-t border-border-subtle pt-1 sm:order-none sm:w-auto sm:border-t-0 sm:border-l sm:pt-0 sm:pl-3">
                <i class="ph ph-map-pin text-xl text-forest" aria-hidden="true"></i>
                <span class="sr-only">{{ __('lakbay.home.locations') }}</span>
                <select name="area" x-model="region" @focus="closePanel()" @change="selectedLocation = $event.target.value; query.trim().length >= 2 && scheduleSearch(query)" class="min-h-11 min-w-0 flex-1 cursor-pointer bg-transparent text-sm font-medium sm:max-w-40">
                    <option value="">{{ __('lakbay.home.anywhere') }}</option>
                    @foreach($cities as $city)
                        <option value="{{ $city->slug }}">{{ $city->name }}</option>
                    @endforeach
                </select>
            </label>
        @endif
        <button
            type="submit"
            class="inline-flex min-h-11 min-w-11 shrink-0 items-center justify-center gap-2 rounded-md bg-forest px-4 text-sm font-semibold text-white hover:bg-forest-hover cursor-pointer"
        >
            <span class="sr-only sm:not-sr-only">{{ __('lakbay.home.search_action') }}</span>
            <i class="ph ph-arrow-right text-base" aria-hidden="true"></i>
        </button>
        <x-place-previews />
    </form>

    <!-- Progressively revealed panel (adaptive bottom sheet on mobile) -->
    <div
        id="lakbay-composer-panel"
        x-show="open"
        x-transition.opacity.duration.150ms
        x-cloak
        role="region"
        aria-label="Discovery assistant"
        class="composer-shadow fixed inset-x-0 bottom-0 z-50 max-h-[82vh] overflow-y-auto rounded-t-2xl border border-border-strong bg-surface p-5 sm:absolute sm:inset-x-0 sm:bottom-auto sm:top-[calc(100%+8px)] sm:rounded-lg"
    >
        <!-- Default Search Mode -->
        <div x-show="mode === 'search'" class="grid gap-5 md:grid-cols-[1.2fr_1fr]">
            <div>
                <p class="mb-2 text-xs font-semibold text-ink-muted">{{ __('lakbay.home.try_naturally') }}</p>
                <div class="grid gap-1.5">
                    @foreach ([
                        ['q' => 'Quiet café in Davao with Wi-Fi under ₱500', 'tag' => 'Café'],
                        ['q' => 'Kanang barato lang sa Samal', 'tag' => 'Bisaya'],
                        ['q' => 'Pang-date unta in Davao', 'tag' => 'Dining'],
                        ['q' => 'Family-friendly beaches in Samal', 'tag' => 'Beaches'],
                    ] as $suggestion)
                        <button
                            type="button"
                            @click="useSuggestion(@js($suggestion['q']))"
                            class="flex min-h-11 w-full items-center justify-between gap-3 rounded-md border border-transparent px-3 py-2 text-left text-sm text-ink hover:border-border-subtle hover:bg-canvas cursor-pointer"
                        >
                            <span>{{ $suggestion['q'] }}</span>
                            <span class="shrink-0 text-xs text-ink-muted">{{ $suggestion['tag'] }}</span>
                        </button>
                    @endforeach
                </div>
            </div>

            <div class="flex flex-col justify-between rounded-md border border-border-subtle bg-canvas p-4">
                <div>
                    <p class="text-sm font-semibold text-ink">{{ __('lakbay.home.help_me_find') }}</p>
                    <p class="mt-1 text-xs text-ink-muted">{{ __('lakbay.home.guide_desc') }}</p>
                </div>
                <button
                    type="button"
                    @click="startGuide()"
                    class="mt-4 inline-flex min-h-11 w-full items-center justify-center gap-2 rounded-md border border-forest bg-surface px-4 text-sm font-semibold text-forest hover:bg-forest-soft cursor-pointer"
                >
                    <span>{{ __('lakbay.home.guide_start') }}</span>
                    <i class="ph ph-arrow-right text-base" aria-hidden="true"></i>
                </button>
            </div>
        </div>

        <!-- One-Decision-At-A-Time Guided Discovery (max 3 decisions) -->
        <div x-show="mode === 'guide'" class="space-y-4">
            <div class="flex items-center justify-between gap-3 border-b border-border-subtle pb-3">
                <div class="flex items-center gap-2">
                    <button type="button" @click="goBack()" class="inline-flex min-h-9 items-center gap-1 rounded-md px-2 text-xs font-semibold text-ink-muted hover:bg-canvas hover:text-ink cursor-pointer">
                        <i class="ph ph-arrow-left text-sm" aria-hidden="true"></i>
                        <span>Back</span>
                    </button>
                    <span class="text-xs font-medium text-ink-muted" x-text="`Step ${step} of 3`"></span>
                </div>
                <button type="button" @click="skipStep()" class="min-h-9 px-2 text-xs font-semibold text-forest hover:underline cursor-pointer">
                    Skip
                </button>
            </div>

            <!-- Step 1: Visual Experience Selection -->
            <div x-show="step === 1">
                <p class="mb-3 font-serif text-xl font-medium text-ink">What kind of experience are you looking for?</p>
                <div class="grid gap-2 sm:grid-cols-2 lg:grid-cols-3">
                    <template x-for="opt in categoryOptions" :key="opt.value">
                        <button
                            type="button"
                            @click="pickCategory(opt.value)"
                            class="flex min-h-16 items-start gap-3 rounded-md border border-border-subtle bg-canvas p-3 text-left hover:border-forest hover:bg-forest-soft/50 cursor-pointer"
                        >
                            <i class="ph text-xl text-forest mt-0.5 shrink-0" :class="opt.icon" aria-hidden="true"></i>
                            <span class="min-w-0">
                                <span class="block text-sm font-semibold text-ink" x-text="opt.label"></span>
                                <span class="block text-xs text-ink-muted" x-text="opt.hint"></span>
                            </span>
                        </button>
                    </template>
                </div>
            </div>

            <!-- Step 2: Category-Adapted Budget Options & Units -->
            <div x-show="step === 2">
                <p class="mb-3 font-serif text-xl font-medium text-ink">What budget feels comfortable?</p>
                <div class="grid gap-2 sm:grid-cols-3">
                    <template x-for="opt in budgetOptions" :key="opt.label">
                        <button
                            type="button"
                            @click="pickBudget(opt.value)"
                            class="flex min-h-16 flex-col justify-center rounded-md border border-border-subtle bg-canvas p-3.5 text-left hover:border-forest hover:bg-forest-soft/50 cursor-pointer"
                        >
                            <span class="text-sm font-semibold text-ink" x-text="opt.label"></span>
                            <span class="text-xs text-ink-muted" x-text="opt.unit"></span>
                        </button>
                    </template>
                </div>
            </div>

            <!-- Step 3: Optional Location Preference -->
            <div x-show="step === 3">
                <p class="mb-3 font-serif text-xl font-medium text-ink">Where would you like to explore?</p>
                <div class="grid gap-2 sm:grid-cols-3">
                    <template x-for="opt in locationOptions" :key="opt.label">
                        <button
                            type="button"
                            @click="pickLocation(opt.value)"
                            class="flex min-h-16 flex-col justify-center rounded-md border border-border-subtle bg-canvas p-3.5 text-left hover:border-forest hover:bg-forest-soft/50 cursor-pointer"
                        >
                            <span class="text-sm font-semibold text-ink" x-text="opt.label"></span>
                            <span class="text-xs text-ink-muted" x-text="opt.hint"></span>
                        </button>
                    </template>
                </div>
            </div>
        </div>

        <div class="mt-4 flex items-center justify-end gap-2 border-t border-border-subtle pt-3">
            <button type="button" @click="closePanel()" class="inline-flex min-h-9 items-center rounded-md border border-border-subtle px-3 text-xs font-medium text-ink-muted hover:text-ink cursor-pointer">
                Close
            </button>
        </div>
    </div>
</div>
