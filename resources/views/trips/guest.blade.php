@extends('layouts.app')

@section('title', __('lakbay.trips.workspace_title') . ' — LakbayLink')

@section('content')
<div
    class="relative overflow-hidden py-8 sm:py-12"
    @trip-stop-added.window="receiveStop($event.detail)"
    x-data="lakbayGuestTrips(@js($catalogDestinations ?? []))"
>
    <x-cartographic-bg variant="heading" />

    <div class="lakbay-container relative">
        <div class="grid gap-8 lg:grid-cols-12 lg:items-start lg:gap-12">
            {{-- Left column: Editorial intro + secondary sign-in --}}
            <div class="lg:col-span-5">
                <p class="text-[11px] font-semibold uppercase tracking-[0.18em] text-terracotta-ink">
                    {{ __('lakbay.trips.guest_kicker') }}
                </p>
                <h1 class="mt-2 font-serif text-3xl font-medium leading-[1.12] tracking-tight text-forest sm:text-4xl lg:text-[2.75rem]">
                    {{ __('lakbay.trips.guest_title') }}
                </h1>
                <p class="mt-3 max-w-md text-sm leading-relaxed text-ink-muted sm:text-base">
                    {{ __('lakbay.trips.guest_body') }}
                </p>

                <div class="mt-6 flex flex-wrap items-center gap-3">
                    <button
                        type="button"
                        @click="focusOrStartDraft()"
                        class="inline-flex min-h-11 items-center gap-2 rounded-full bg-forest px-6 text-sm font-semibold text-white transition hover:bg-forest-hover cursor-pointer"
                    >
                        <i class="ph ph-compass text-base" aria-hidden="true"></i>
                        <span>{{ __('lakbay.trips.start_planning') }}</span>
                    </button>
                    <a
                        href="{{ route('explore') }}"
                        class="inline-flex min-h-11 items-center gap-2 rounded-full border border-border-strong bg-surface px-5 text-sm font-medium text-ink transition hover:border-forest hover:text-forest"
                    >
                        <span>{{ __('lakbay.trips.continue_guest') }}</span>
                        <i class="ph ph-arrow-up-right text-sm" aria-hidden="true"></i>
                    </a>
                </div>

                @unless(config('app.browse_only'))
                <div class="mt-8 border-t border-border-subtle pt-5">
                    <div class="flex items-start gap-3">
                        <i class="ph ph-sign-in mt-0.5 text-lg text-forest shrink-0" aria-hidden="true"></i>
                        <div class="min-w-0 text-sm">
                            <h2 class="mb-1 font-semibold">{{ __('lakbay.trips.auth_heading') }}</h2>
                            <p class="text-ink-muted">{{ __('lakbay.trips.guest_auth_hint') }}</p>
                            <div class="mt-2.5 flex flex-wrap items-center gap-x-4 gap-y-2">
                                <a href="{{ route('login', ['intended' => route('trips.index')]) }}" class="inline-flex min-h-10 items-center font-semibold text-forest underline decoration-forest/30 underline-offset-4 hover:decoration-forest">
                                    {{ __('lakbay.trips.sign_in_cta') }}
                                </a>
                                <a href="{{ route('register') }}" class="inline-flex min-h-10 items-center text-ink-muted hover:text-ink">
                                    {{ __('lakbay.trips.create_account_cta') }}
                                </a>
                            </div>
                        </div>
                    </div>
                </div>

                @endunless
                {{-- Local draft switcher when guest already has drafts --}}
                <template x-if="drafts.length > 0">
                    <div class="mt-6 rounded-xl border border-border-subtle bg-surface/80 p-4">
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-xs font-semibold uppercase tracking-wider text-ink-muted">
                                {{ __('lakbay.trips.saved_on_device') }} (<span x-text="drafts.length"></span>)
                            </span>
                            <button
                                type="button"
                                @click="createNewDraft()"
                                class="inline-flex min-h-8 items-center gap-1 text-xs font-semibold text-forest hover:underline cursor-pointer"
                            >
                                <i class="ph ph-plus" aria-hidden="true"></i>
                                <span>{{ __('lakbay.trips.new_draft') }}</span>
                            </button>
                        </div>
                        <div class="mt-2.5 flex flex-wrap gap-2">
                            <template x-for="(draft, idx) in drafts" :key="draft.id">
                                <button
                                    type="button"
                                    @click="activeIndex = idx"
                                    :class="activeIndex === idx ? 'bg-forest text-white border-forest' : 'bg-canvas text-ink border-border-subtle hover:border-forest'"
                                    class="inline-flex min-h-9 items-center gap-1.5 rounded-full border px-3.5 text-xs font-medium transition cursor-pointer"
                                >
                                    <span x-text="draft.title || @js(__('lakbay.trips.untitled'))" class="truncate max-w-[160px]"></span>
                                </button>
                            </template>
                        </div>
                    </div>
                </template>
            </div>

            {{-- Right column: Interactive local itinerary workspace --}}
            <div class="lg:col-span-7">
                <div class="rounded-2xl border border-border-subtle bg-surface p-5 shadow-sm sm:p-7">
                    {{-- Header & live estimated total --}}
                    <div class="flex flex-wrap items-start justify-between gap-3 border-b border-border-subtle pb-4">
                        <div>
                            <span class="inline-flex items-center gap-1.5 text-[11px] font-semibold uppercase tracking-[0.14em] text-forest">
                                <i class="ph ph-map-trifold text-sm" aria-hidden="true"></i>
                                <span>{{ __('lakbay.trips.draft_workspace_kicker') }}</span>
                            </span>
                            <p class="mt-0.5 text-xs text-ink-muted" x-text="statusMessage || '{{ __('lakbay.trips.guest_preserved') }}'"></p>
                        </div>
                        <div class="text-right">
                            <span class="block text-[11px] uppercase tracking-wider text-ink-muted">{{ __('lakbay.trips.estimated_total') }}</span>
                            <span class="font-serif text-xl font-medium text-forest" x-text="estimateLabel()" aria-live="polite"></span>
                        </div>
                    </div>

                    {{-- Active draft metadata (progressive disclosure: title first, optional details toggle) --}}
                    <div class="mt-5 space-y-4">
                        <div class="flex flex-wrap items-end gap-3">
                            <div class="min-w-0 flex-1">
                                <label for="guest-trip-title" class="mb-1 block text-xs font-semibold text-ink-muted">
                                    {{ __('lakbay.trips.trip_name') }}
                                </label>
                                <input
                                    id="guest-trip-title"
                                    x-ref="titleInput"
                                    type="text"
                                    maxlength="160"
                                    x-model="activeDraft.title"
                                    @input="persist()"
                                    placeholder="{{ __('lakbay.trips.draft_name_placeholder') }}"
                                    class="min-h-11 w-full rounded-lg border border-border-strong bg-canvas px-3.5 text-sm font-medium text-ink focus:border-forest focus:outline-none"
                                >
                            </div>
                            <button
                                type="button"
                                @click="showDetails = !showDetails"
                                class="inline-flex min-h-11 items-center gap-1.5 rounded-lg border border-border-subtle bg-canvas px-3.5 text-xs font-medium text-ink-muted hover:border-forest hover:text-ink cursor-pointer"
                            >
                                <i class="ph ph-sliders-horizontal text-sm" aria-hidden="true"></i>
                                <span x-text="showDetails ? '{{ __('lakbay.explore.hide') }}' : '{{ __('lakbay.trips.details') }}'"></span>
                            </button>
                            <template x-if="drafts.length > 0">
                                <button
                                    type="button"
                                    @click="deleteActiveDraft()"
                                    title="{{ __('lakbay.trips.delete_draft') }}"
                                    aria-label="{{ __('lakbay.trips.delete_draft') }}"
                                    class="inline-flex min-h-11 min-w-11 items-center justify-center rounded-lg border border-border-subtle text-ink-muted hover:border-terracotta hover:text-terracotta-ink cursor-pointer"
                                >
                                    <i class="ph ph-trash text-base" aria-hidden="true"></i>
                                </button>
                            </template>
                        </div>

                        <div x-show="showDetails" x-cloak class="grid gap-3 rounded-xl border border-border-subtle bg-canvas p-3.5 sm:grid-cols-3">
                            <div>
                                <label for="guest-travelers" class="mb-1 block text-xs font-medium text-ink-muted">{{ __('lakbay.trips.travelers_label') }}</label>
                                <input id="guest-travelers" type="number" min="1" max="50" x-model.number="activeDraft.travelers_count" @input="persist()" class="min-h-10 w-full rounded-md border border-border-subtle bg-surface px-3 text-sm">
                            </div>
                            <div>
                                <label for="guest-start" class="mb-1 block text-xs font-medium text-ink-muted">{{ __('lakbay.trips.start_date_label') }}</label>
                                <input id="guest-start" type="date" x-model="activeDraft.start_date" @change="persist()" class="min-h-10 w-full rounded-md border border-border-subtle bg-surface px-3 text-sm">
                            </div>
                            <div>
                                <label for="guest-end" class="mb-1 block text-xs font-medium text-ink-muted">{{ __('lakbay.trips.end_date_label') }}</label>
                                <input id="guest-end" type="date" x-model="activeDraft.end_date" @change="persist()" class="min-h-10 w-full rounded-md border border-border-subtle bg-surface px-3 text-sm">
                            </div>
                        </div>

                        {{-- Day-by-day route organizer --}}
                        <div class="space-y-4">
                            <template x-for="(day, dayIdx) in activeDraft.days" :key="dayIdx">
                                <div class="rounded-xl border border-border-subtle bg-canvas/70 p-4">
                                    <div class="flex items-center justify-between gap-2">
                                        <div class="flex items-center gap-2">
                                            <span class="inline-flex h-6 w-6 items-center justify-center rounded-full bg-forest text-xs font-semibold text-white" x-text="day.day_number"></span>
                                            <h2 class="font-serif text-base font-medium text-ink" x-text="day.title"></h2>
                                        </div>
                                        <template x-if="activeDraft.days.length > 1">
                                            <button type="button" @click="removeDay(dayIdx)" class="text-xs text-ink-muted hover:text-terracotta-ink cursor-pointer">
                                                Remove day
                                            </button>
                                        </template>
                                    </div>

                                    {{-- Stops in day --}}
                                    <div class="mt-3 space-y-2">
                                        <template x-if="day.items.length === 0">
                                            <p class="rounded-lg border border-dashed border-border-subtle px-3 py-2.5 text-xs text-ink-muted">
                                                {{ __('lakbay.trips.no_stops_yet') }}
                                            </p>
                                        </template>

                                        <template x-for="(item, itemIdx) in day.items" :key="itemIdx">
                                            <div class="flex items-center justify-between gap-2 rounded-lg border border-border-subtle bg-surface px-3 py-2">
                                                <div class="min-w-0 flex-1">
                                                    <p class="truncate text-sm font-medium text-ink" x-text="item.title"></p>
                                                    <template x-if="item.slug && catalog.some(p => p.slug === item.slug)">
                                                        <button type="button" :data-map-place="item.slug" aria-haspopup="dialog"
                                                            class="inline-flex min-h-9 items-center gap-1 text-sm font-semibold text-forest hover:underline">
                                                            <i class="ph ph-map-pin" aria-hidden="true"></i>{{ __('lakbay.map.view') }}
                                                        </button>
                                                    </template>
                                                    <p class="text-xs text-ink-muted">
                                                        <span x-text="item.city || @js(__('lakbay.trips.custom_stop'))"></span>
                                                        <span> · <span x-text="estimateLabel(item)"></span></span>
                                                    </p>
                                                </div>
                                                <div class="flex shrink-0 items-center gap-1">
                                                    <button type="button" @click="moveItem(dayIdx, itemIdx, -1)" :disabled="itemIdx === 0" class="inline-flex h-8 w-8 items-center justify-center rounded border border-border-subtle text-ink-muted hover:text-ink disabled:opacity-30 cursor-pointer" aria-label="{{ __('lakbay.trips.move_up') }}">
                                                        <i class="ph ph-arrow-up text-xs" aria-hidden="true"></i>
                                                    </button>
                                                    <button type="button" @click="moveItem(dayIdx, itemIdx, 1)" :disabled="itemIdx === day.items.length - 1" class="inline-flex h-8 w-8 items-center justify-center rounded border border-border-subtle text-ink-muted hover:text-ink disabled:opacity-30 cursor-pointer" aria-label="{{ __('lakbay.trips.move_down') }}">
                                                        <i class="ph ph-arrow-down text-xs" aria-hidden="true"></i>
                                                    </button>
                                                    <button type="button" @click="removeItem(dayIdx, itemIdx)" class="inline-flex h-8 w-8 items-center justify-center rounded border border-border-subtle text-ink-muted hover:text-terracotta-ink cursor-pointer" aria-label="{{ __('lakbay.trips.remove_stop') }}">
                                                        <i class="ph ph-x text-xs" aria-hidden="true"></i>
                                                    </button>
                                                </div>
                                            </div>
                                        </template>
                                    </div>

                                    {{-- Add stop controls --}}
                                    <div class="mt-3 flex flex-col gap-2 sm:flex-row">
                                        <template x-if="catalog.length > 0">
                                            <select
                                                x-model="day._selectedSlug"
                                                :aria-label="@js(__('lakbay.trips.catalog_stop')) + ' · ' + (dayIdx + 1)"
                                                @change="$nextTick(() => addCatalogStop(dayIdx))"
                                                class="min-h-10 flex-1 rounded-lg border border-border-subtle bg-surface px-3 text-xs text-ink"
                                            >
                                                <option value="">+ {{ __('lakbay.trips.catalog_stop') }}</option>
                                                <template x-for="dest in catalog" :key="dest.slug">
                                                    <option :value="dest.slug" x-text="dest.name + ' (' + dest.city + ')'"></option>
                                                </template>
                                            </select>
                                        </template>
                                        <div class="flex flex-1 gap-2">
                                            <input
                                                type="text"
                                                x-model="day._customTitle"
                                                @keydown.enter.prevent="addCustomStop(dayIdx)"
                                                placeholder="{{ __('lakbay.trips.custom_stop_placeholder') }}"
                                                class="min-h-10 min-w-0 flex-1 rounded-lg border border-border-subtle bg-surface px-3 text-xs text-ink"
                                            >
                                            <input
                                                type="number"
                                                min="0"
                                                step="1"
                                                x-model="day._customCost"
                                                @keydown.enter.prevent="addCustomStop(dayIdx)"
                                                placeholder="{{ __('lakbay.trips.cost_placeholder') }}"
                                                class="min-h-10 w-24 rounded-lg border border-border-subtle bg-surface px-2.5 text-xs text-ink"
                                            >
                                            <button
                                                type="button"
                                                @click="addCustomStop(dayIdx)"
                                                class="inline-flex min-h-10 shrink-0 items-center gap-1 rounded-lg bg-forest px-3 text-xs font-semibold text-white hover:bg-forest-hover cursor-pointer"
                                            >
                                                <i class="ph ph-plus" aria-hidden="true"></i>
                                                <span>{{ __('lakbay.trips.add_stop') }}</span>
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            </template>

                            <button
                                type="button"
                                @click="addDay()"
                                class="inline-flex min-h-10 items-center gap-1.5 rounded-lg border border-dashed border-border-strong px-4 text-xs font-semibold text-forest hover:bg-canvas cursor-pointer"
                            >
                                <i class="ph ph-calendar-plus text-sm" aria-hidden="true"></i>
                                <span>{{ __('lakbay.trips.add_day') }}</span>
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('alpine:init', () => {
    Alpine.data('lakbayGuestTrips', (catalog) => ({
        storageKey: 'lakbay_guest_trips_v1',
        catalog: catalog || [],
        drafts: [],
        activeIndex: 0,
        showDetails: false,
        statusMessage: '',

        get activeDraft() {
            if (!this.drafts[this.activeIndex]) {
                return this.blankDraft();
            }
            return this.drafts[this.activeIndex];
        },

        init() {
            try {
                const raw = localStorage.getItem(this.storageKey);
                const parsed = raw ? JSON.parse(raw) : [];
                if (Array.isArray(parsed) && parsed.length > 0) {
                    this.drafts = parsed.map((d) => ({
                        ...this.blankDraft(),
                        ...d,
                        days: (d.days && d.days.length ? d.days : [{ day_number: 1, title: @js(__('lakbay.trips.day_name')) + ' 1', items: [] }]).map((day) => ({
                            ...day,
                            _selectedSlug: '',
                            _customTitle: '',
                            _customCost: '',
                        })),
                    }));
                } else {
                    this.drafts = [this.blankDraft(@js(__('lakbay.trips.weekend')))];
                }
            } catch (e) {
                this.drafts = [this.blankDraft(@js(__('lakbay.trips.weekend')))];
            }
        },

        blankDraft(title = '') {
            return {
                id: 'draft_' + Date.now() + '_' + Math.random().toString(36).slice(2, 6),
                title: title,
                travelers_count: 2,
                start_date: '',
                end_date: '',
                days: [
                    { day_number: 1, title: @js(__('lakbay.trips.day_name')) + ' 1', items: [], _selectedSlug: '', _customTitle: '', _customCost: '' },
                ],
            };
        },

        focusOrStartDraft() {
            if (this.drafts.length === 0) {
                this.createNewDraft();
            }
            this.$nextTick(() => this.$refs.titleInput?.focus());
        },

        createNewDraft() {
            this.drafts.unshift(this.blankDraft(''));
            this.activeIndex = 0;
            this.persist();
            this.$nextTick(() => this.$refs.titleInput?.focus());
        },

        deleteActiveDraft() {
            if (this.drafts.length <= 1) {
                this.drafts = [this.blankDraft('')];
                this.activeIndex = 0;
            } else {
                this.drafts.splice(this.activeIndex, 1);
                this.activeIndex = Math.max(0, this.activeIndex - 1);
            }
            this.persist();
        },

        addDay() {
            const nextNum = this.activeDraft.days.length + 1;
            this.activeDraft.days.push({
                day_number: nextNum,
                title: @js(__('lakbay.trips.day_name')) + ' ' + nextNum,
                items: [],
                _selectedSlug: '',
                _customTitle: '',
                _customCost: '',
            });
            this.persist();
        },

        removeDay(dayIdx) {
            if (this.activeDraft.days.length <= 1) return;
            this.activeDraft.days.splice(dayIdx, 1);
            this.activeDraft.days.forEach((d, idx) => {
                d.day_number = idx + 1;
                d.title = @js(__('lakbay.trips.day_name')) + ' ' + (idx + 1);
            });
            this.persist();
        },

        receiveStop({index, dayIndex, item}) {
            const day = this.drafts[index]?.days[dayIndex];
            if (day && !day.items.some(stop => stop.slug === item.slug)) day.items.push(item);
        },

        addCatalogStop(dayIdx) {
            const day = this.activeDraft.days[dayIdx];
            if (!day || !day._selectedSlug) return;
            const dest = this.catalog.find((c) => c.slug === day._selectedSlug);
            if (!dest) return;
            day.items.push({
                slug: dest.slug,
                title: dest.name,
                city: dest.city,
                estimated_cost_php: dest.price_php,
            });
            day._selectedSlug = '';
            this.persist();
        },

        addCustomStop(dayIdx) {
            const day = this.activeDraft.days[dayIdx];
            const title = (day?._customTitle || '').trim();
            if (!title) return;
            const cost = day._customCost !== '' && day._customCost !== null ? Number(day._customCost) : null;
            day.items.push({
                slug: null,
                title: title,
                city: @js(__('lakbay.trips.custom_stop')),
                estimated_cost_php: Number.isFinite(cost) ? cost : null,
            });
            day._customTitle = '';
            day._customCost = '';
            this.persist();
        },

        moveItem(dayIdx, itemIdx, delta) {
            const items = this.activeDraft.days[dayIdx]?.items;
            if (!items) return;
            const target = itemIdx + delta;
            if (target < 0 || target >= items.length) return;
            const [moved] = items.splice(itemIdx, 1);
            items.splice(target, 0, moved);
            this.persist();
        },

        removeItem(dayIdx, itemIdx) {
            this.activeDraft.days[dayIdx]?.items.splice(itemIdx, 1);
            this.persist();
        },

        estimateLabel(stop = null) {
            const draft = this.activeDraft;
            const items = stop ? [stop] : (draft.days || []).flatMap(day => day.items || []);
            const unknown = @js(__('lakbay.trips.cost_unknown'));
            if (!items.length) return '—';
            let min = 0, max = 0, missing = 0;
            for (const item of items) {
                const place = item.slug ? this.catalog.find(d => d.slug === item.slug) : null;
                const amount = place ? place.price_php : item.estimated_cost_php;
                let factor = 1;
                if (['per_person', 'entrance_fee', 'day_tour', 'per_activity'].includes(place?.price_unit)) {
                    factor = Number(draft.travelers_count);
                } else if (place?.price_unit === 'per_night') {
                    factor = (Date.parse(draft.end_date) - Date.parse(draft.start_date)) / 86400000;
                    if (factor > 60) factor = 0;
                }
                if (amount == null || amount === '' || !Number.isFinite(Number(amount)) || !Number.isInteger(factor) || factor < 1) {
                    missing++;
                    continue;
                }
                min += Math.round(amount * 100) * factor;
                max += Math.round((place?.price_max_php ?? amount) * 100) * factor;
            }
            if (missing === items.length) return unknown;
            const range = min === max ? this.formatPhp(min / 100) : this.formatPhp(min / 100) + '–' + this.formatPhp(max / 100);
            return missing ? range + ' · ' + @js(__('lakbay.trips.partial_cost')) : range;
        },

        formatPhp(amount) {
            const num = Number(amount) || 0;
            return '₱' + num.toLocaleString('en-PH', { maximumFractionDigits: 2 });
        },

        persist() {
            try {
                const clean = this.drafts
                    .filter((d) => (d.title || '').trim() !== '' || d.days.some((day) => day.items.length > 0))
                    .map((d) => ({
                        id: d.id,
                        title: d.title,
                        travelers_count: d.travelers_count,
                        start_date: d.start_date,
                        end_date: d.end_date,
                        days: d.days.map((day) => ({
                            day_number: day.day_number,
                            title: day.title,
                            items: day.items,
                        })),
                    }));
                localStorage.setItem(this.storageKey, JSON.stringify(clean));
                this.statusMessage = clean.length ? '{{ __('lakbay.trips.saved_on_device') }}' : '';
            } catch (e) {
                this.statusMessage = @js(__('lakbay.trips.storage_error'));
            }
        },
    }));
});
</script>
@endsection
