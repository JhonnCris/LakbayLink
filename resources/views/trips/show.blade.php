@extends('layouts.app')

@section('title', $trip->title . ' — LakbayLink')

@section('content')
<div
    x-data="{ pickerOpen: false, pickerDayId: {{ $trip->days->first()?->id ?? 'null' }}, customOpen: false, shareOpen: false, settingsOpen: false }"
    @keydown.escape.window="pickerOpen = false; customOpen = false; shareOpen = false; settingsOpen = false"
    class="lakbay-container py-6 sm:py-8"
>
    <!-- Trip Identity & Header -->
    <div class="mb-6 flex flex-wrap items-start justify-between gap-4 border-b border-border-subtle pb-5">
        <div class="min-w-0">
            <a href="{{ route('trips.index') }}" class="inline-flex items-center gap-1 text-xs font-medium text-ink-muted hover:text-ink">
                <i class="ph ph-arrow-left text-xs" aria-hidden="true"></i>
                My trips
            </a>
            <h1 class="mt-1 font-serif text-[clamp(1.75rem,3vw,2.4rem)] font-medium leading-tight text-ink">
                {{ $trip->title }}
            </h1>
            <p class="mt-1 text-sm text-ink-muted">
                @if ($trip->travelers_count) {{ $trip->travelers_count }} {{ \Illuminate\Support\Str::plural('traveler', $trip->travelers_count) }} @else Flexible group @endif
                · @if ($trip->nights_count !== null) {{ $trip->nights_count }} {{ \Illuminate\Support\Str::plural('night', $trip->nights_count) }} @else Undated @endif
                · {{ $trip->isActivelyShared() ? 'Shared (read-only)' : 'Private' }}
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <button type="button" @click="settingsOpen = !settingsOpen" class="inline-flex min-h-10 items-center gap-1.5 rounded-md border border-border-subtle bg-surface px-3 text-xs font-semibold text-ink hover:border-forest cursor-pointer">
                <i class="ph ph-sliders-horizontal text-sm" aria-hidden="true"></i>
                Trip settings
            </button>
            <button type="button" @click="shareOpen = !shareOpen" class="inline-flex min-h-10 items-center gap-1.5 rounded-md border border-border-subtle bg-surface px-3 text-xs font-semibold text-ink hover:border-forest cursor-pointer">
                <i class="ph ph-share-network text-sm" aria-hidden="true"></i>
                Share
            </button>
            <a href="{{ route('trips.print', $trip) }}" target="_blank" class="inline-flex min-h-10 items-center gap-1.5 rounded-md border border-border-subtle bg-surface px-3 text-xs font-semibold text-ink hover:border-forest">
                <i class="ph ph-printer text-sm" aria-hidden="true"></i>
                Print
            </a>
        </div>
    </div>

    <!-- Collapsible Trip Settings Panel -->
    <form action="{{ route('trips.update', $trip) }}" method="post" x-show="settingsOpen" x-cloak class="mb-6 rounded-lg border border-border-strong bg-surface p-5">
        @csrf
        @method('PUT')
        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <div class="sm:col-span-2">
                <label for="u-title" class="mb-1 block text-xs font-semibold text-ink-muted">Trip name</label>
                <input id="u-title" name="title" value="{{ $trip->title }}" required class="min-h-10 w-full rounded-md border border-border-subtle bg-canvas px-3 text-sm">
            </div>
            <div>
                <label for="u-travelers" class="mb-1 block text-xs font-semibold text-ink-muted">Travelers</label>
                <input id="u-travelers" type="number" min="1" max="50" name="travelers_count" value="{{ $trip->travelers_count }}" class="min-h-10 w-full rounded-md border border-border-subtle bg-canvas px-3 text-sm">
            </div>
            <div>
                <label for="u-nights" class="mb-1 block text-xs font-semibold text-ink-muted">Nights</label>
                <input id="u-nights" type="number" min="0" max="60" name="nights_count" value="{{ $trip->nights_count }}" class="min-h-10 w-full rounded-md border border-border-subtle bg-canvas px-3 text-sm">
            </div>
            <div>
                <label for="u-budget" class="mb-1 block text-xs font-semibold text-ink-muted">Planned budget (PHP)</label>
                <input id="u-budget" type="number" min="0" step="1" name="budget_limit_php" value="{{ $trip->budget_limit_php }}" class="min-h-10 w-full rounded-md border border-border-subtle bg-canvas px-3 text-sm">
            </div>
            <div class="sm:col-span-2 lg:col-span-3">
                <label for="u-notes" class="mb-1 block text-xs font-semibold text-ink-muted">Private notes</label>
                <input id="u-notes" name="notes" value="{{ $trip->notes }}" class="min-h-10 w-full rounded-md border border-border-subtle bg-canvas px-3 text-sm">
            </div>
        </div>
        <div class="mt-4 flex justify-end gap-2">
            <button type="button" @click="settingsOpen = false" class="min-h-9 rounded-md border border-border-subtle px-3 text-xs font-medium cursor-pointer">Close</button>
            <button type="submit" class="min-h-9 rounded-md bg-forest px-4 text-xs font-semibold text-white hover:bg-forest-hover cursor-pointer">Save changes</button>
        </div>
    </form>

    <!-- Collapsible Share Settings Panel -->
    <div x-show="shareOpen" x-cloak class="mb-6 rounded-lg border border-border-strong bg-surface p-5 space-y-3">
        <div class="flex items-center justify-between">
            <h2 class="text-sm font-semibold text-ink">Read-only itinerary sharing</h2>
            <button type="button" @click="shareOpen = false" class="text-xs text-ink-muted hover:text-ink cursor-pointer">Close</button>
        </div>
        <p class="text-xs text-ink-muted">Trips are private by default. Shared links are unindexed (`noindex`) and never expose your account details.</p>

        @if ($trip->isActivelyShared())
            <div class="flex flex-wrap items-center gap-2 rounded-md border border-forest/25 bg-forest-soft p-3 text-xs">
                <span class="font-medium text-forest-soft-ink">Active share link:</span>
                <a href="{{ route('trips.shared', $trip->share_token) }}" target="_blank" class="underline break-all text-forest-soft-ink">
                    {{ route('trips.shared', $trip->share_token) }}
                </a>
            </div>
        @endif

        <form action="{{ route('trips.share', $trip) }}" method="post" class="flex flex-wrap items-center gap-4 text-xs">
            @csrf
            <label class="flex items-center gap-1.5">
                <input type="checkbox" name="include_budget" value="1" @checked($trip->share_include_budget)>
                <span>Include budget estimate</span>
            </label>
            <label class="flex items-center gap-1.5">
                <input type="checkbox" name="include_notes" value="1" @checked($trip->share_include_notes)>
                <span>Include personal notes</span>
            </label>
            <div class="ml-auto flex gap-2">
                <button type="submit" name="action" value="enable" class="min-h-9 rounded-md bg-forest px-3.5 font-semibold text-white hover:bg-forest-hover cursor-pointer">
                    {{ $trip->isActivelyShared() ? 'Update link' : 'Create share link' }}
                </button>
                @if ($trip->isActivelyShared())
                    <button type="submit" name="action" value="revoke" class="min-h-9 rounded-md border border-red-300 px-3.5 font-semibold text-red-700 hover:bg-red-50 cursor-pointer">Revoke</button>
                @endif
            </div>
        </form>
    </div>

    <!-- Main Two-Column Layout: Itinerary Timeline + Contextual Budget Summary -->
    <div class="grid gap-8 lg:grid-cols-[1.6fr_1fr] lg:items-start">
        <div class="space-y-6 min-w-0">
            @if (!empty($budget['warnings']))
                <div class="rounded-lg border border-amber-300 bg-amber-50 p-4 text-xs text-amber-900 space-y-1">
                    <p class="font-semibold">Planning notes</p>
                    <ul class="list-disc pl-4 space-y-0.5">
                        @foreach ($budget['warnings'] as $warning)
                            <li>{{ $warning }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            @foreach ($trip->days as $day)
                <section class="rounded-lg border border-border-subtle bg-surface p-5" aria-label="{{ $day->title }}">
                    <div class="mb-4 flex flex-wrap items-center justify-between gap-2 border-b border-border-subtle pb-3">
                        <h2 class="font-serif text-xl font-medium text-ink">{{ $day->title ?? "Day {$day->day_number}" }}</h2>
                        <div class="flex flex-wrap gap-2">
                            <button
                                type="button"
                                @click="pickerDayId = {{ $day->id }}; pickerOpen = true"
                                class="inline-flex min-h-9 items-center gap-1 rounded-md border border-forest bg-surface px-3 text-xs font-semibold text-forest hover:bg-forest-soft cursor-pointer"
                            >
                                <i class="ph ph-plus text-xs" aria-hidden="true"></i>
                                Add place
                            </button>
                            <button
                                type="button"
                                @click="pickerDayId = {{ $day->id }}; customOpen = true"
                                class="inline-flex min-h-9 items-center gap-1 rounded-md border border-border-subtle bg-canvas px-3 text-xs font-medium text-ink hover:border-border-strong cursor-pointer"
                            >
                                Custom entry
                            </button>
                        </div>
                    </div>

                    @if ($day->activities->isEmpty())
                        <p class="py-4 text-center text-sm text-ink-muted">No activities yet for this day.</p>
                    @else
                        <ol class="space-y-3">
                            @foreach ($day->activities as $act)
                                <li class="rounded-md border border-border-subtle bg-canvas p-3.5">
                                    <div class="flex flex-wrap items-start justify-between gap-3">
                                        <div class="min-w-0 flex-1">
                                            <div class="flex flex-wrap items-center gap-2 text-xs text-ink-muted">
                                                @if ($act->start_time) <span>{{ substr($act->start_time, 0, 5) }}</span> · @endif
                                                <span>{{ $act->is_custom ? 'Custom activity' : ($act->destination?->primaryCategory?->name ?? 'Destination') }}</span>
                                                @if ($act->destination && $act->destination->publication_status !== 'published')
                                                    <span class="rounded bg-amber-100 px-1.5 py-0.5 font-semibold text-amber-900">Unavailable publicly</span>
                                                @endif
                                                @if ($act->is_manual_override)
                                                    <span class="rounded bg-surface-warm px-1.5 py-0.5 font-medium text-ink">Manual cost</span>
                                                @endif
                                            </div>
                                            <h3 class="mt-0.5 text-sm font-semibold text-ink">{{ $act->title }}</h3>
                                            @if ($act->location_text)
                                                <p class="text-xs text-ink-muted">{{ $act->location_text }}</p>
                                            @endif
                                            @if ($act->notes)
                                                <p class="mt-1 text-xs text-ink-muted">{{ $act->notes }}</p>
                                            @endif
                                        </div>

                                        <div class="flex flex-wrap items-center gap-1.5 shrink-0">
                                            @if (!$loop->first)
                                                <form action="{{ route('trips.activities.move', [$trip, $act]) }}" method="post">
                                                    @csrf
                                                    <input type="hidden" name="direction" value="up">
                                                    <button type="submit" aria-label="Move {{ $act->title }} up" class="inline-flex h-8 w-8 items-center justify-center rounded border border-border-subtle bg-surface text-ink-muted hover:text-ink cursor-pointer">
                                                        <i class="ph ph-arrow-up text-xs" aria-hidden="true"></i>
                                                    </button>
                                                </form>
                                            @endif
                                            @if (!$loop->last)
                                                <form action="{{ route('trips.activities.move', [$trip, $act]) }}" method="post">
                                                    @csrf
                                                    <input type="hidden" name="direction" value="down">
                                                    <button type="submit" aria-label="Move {{ $act->title }} down" class="inline-flex h-8 w-8 items-center justify-center rounded border border-border-subtle bg-surface text-ink-muted hover:text-ink cursor-pointer">
                                                        <i class="ph ph-arrow-down text-xs" aria-hidden="true"></i>
                                                    </button>
                                                </form>
                                            @endif
                                            @if ($trip->days->count() > 1)
                                                <form action="{{ route('trips.activities.move', [$trip, $act]) }}" method="post">
                                                    @csrf
                                                    <select name="target_day_id" onchange="if(this.value) this.form.submit()" aria-label="Move {{ $act->title }} to day" class="h-8 rounded border border-border-subtle bg-surface px-1.5 text-[11px]">
                                                        <option value="">Move to…</option>
                                                        @foreach ($trip->days->where('id', '!=', $day->id) as $otherDay)
                                                            <option value="{{ $otherDay->id }}">{{ $otherDay->title }}</option>
                                                        @endforeach
                                                    </select>
                                                </form>
                                            @endif
                                            <form action="{{ route('trips.activities.destroy', [$trip, $act]) }}" method="post">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" aria-label="Remove {{ $act->title }}" class="inline-flex h-8 w-8 items-center justify-center rounded border border-border-subtle bg-surface text-ink-muted hover:text-red-700 cursor-pointer">
                                                    <i class="ph ph-trash text-xs" aria-hidden="true"></i>
                                                </button>
                                            </form>
                                        </div>
                                    </div>
                                </li>
                            @endforeach
                        </ol>
                    @endif
                </section>
            @endforeach

            <form action="{{ route('trips.days.store', $trip) }}" method="post">
                @csrf
                <button type="submit" class="inline-flex min-h-10 items-center gap-1.5 rounded-md border border-border-strong bg-surface px-4 text-xs font-semibold text-ink hover:border-forest cursor-pointer">
                    <i class="ph ph-plus text-sm" aria-hidden="true"></i>
                    Add another day
                </button>
            </form>
        </div>

        <!-- Contextual Budget Intelligence Rail -->
        <aside class="rounded-lg border border-border-subtle bg-surface p-5 space-y-4 lg:sticky lg:top-6" aria-label="Trip budget summary">
            <h2 class="font-serif text-xl font-medium text-ink">Budget summary</h2>
            <dl class="divide-y divide-border-subtle text-sm">
                <div class="flex flex-wrap justify-between gap-2 py-2.5">
                    <dt class="text-ink-muted">Estimated total</dt>
                    <dd class="font-semibold text-ink">
                        {{ \App\Domains\TripPlanning\TripBudgetCalculator::formatRange($budget['total_min_centavos'], $budget['total_max_centavos']) }}
                        @if ($budget['is_partial']) <span class="block text-right text-[11px] font-normal text-amber-800">Partial estimate</span> @endif
                    </dd>
                </div>
                @if ($budget['planned_budget_centavos'] !== null)
                    <div class="flex flex-wrap justify-between gap-2 py-2.5">
                        <dt class="text-ink-muted">Planned budget</dt>
                        <dd class="text-ink">{{ \App\Domains\TripPlanning\TripBudgetCalculator::formatPhp($budget['planned_budget_centavos']) }}</dd>
                    </div>
                    <div class="flex flex-wrap justify-between gap-2 py-2.5">
                        <dt class="text-ink-muted">Remaining</dt>
                        <dd class="font-semibold {{ $budget['remaining_min_centavos'] < 0 ? 'text-red-700' : 'text-forest' }}">
                            {{ \App\Domains\TripPlanning\TripBudgetCalculator::formatRange($budget['remaining_min_centavos'], $budget['remaining_max_centavos']) }}
                        </dd>
                    </div>
                @endif
                <div class="flex flex-wrap justify-between gap-2 py-2.5">
                    <dt class="text-ink-muted">Items missing cost</dt>
                    <dd class="text-ink">{{ $budget['unknown_count'] }}</dd>
                </div>
            </dl>

            @if (!empty($budget['breakdown']))
                <div class="border-t border-border-subtle pt-3">
                    <p class="mb-2 text-xs font-semibold text-ink-muted">Breakdown</p>
                    <ul class="space-y-1.5 text-xs">
                        @foreach ($budget['breakdown'] as $cat => $row)
                            <li class="flex justify-between gap-2">
                                <span class="capitalize text-ink-muted">{{ str_replace('_', ' ', $cat) }} ({{ $row['count'] }})</span>
                                <span class="font-medium text-ink">{{ \App\Domains\TripPlanning\TripBudgetCalculator::formatRange($row['min_centavos'], $row['max_centavos']) }}</span>
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <p class="border-t border-border-subtle pt-3 text-[11px] text-ink-muted">
                Estimates use exact PHP pricing units (per-person × travelers, per-night × rooms × nights, per-group once). Not confirmed booking prices.
            </p>
        </aside>
    </div>

    <!-- Contextual Destination Picker (dialog on desktop / bottom sheet on mobile) -->
    <div x-show="pickerOpen" x-cloak class="fixed inset-0 z-50 flex items-end justify-center bg-ink/45 p-0 sm:items-center sm:p-5" role="dialog" aria-modal="true" aria-label="Add destination to itinerary" @click.self="pickerOpen = false">
        <div class="composer-shadow max-h-[84vh] w-full max-w-xl overflow-y-auto rounded-t-2xl border border-border-subtle bg-surface p-5 sm:rounded-lg">
            <div class="mb-4 flex items-center justify-between">
                <h2 class="font-serif text-xl font-medium text-ink">Add a place</h2>
                <button type="button" @click="pickerOpen = false" class="text-xs font-medium text-ink-muted hover:text-ink cursor-pointer">Close</button>
            </div>
            <div class="space-y-2">
                @foreach ($pickerDestinations as $pd)
                    <form action="{{ route('trips.activities.store', $trip) }}" method="post" class="flex items-center justify-between gap-3 rounded-md border border-border-subtle bg-canvas p-3">
                        @csrf
                        <input type="hidden" name="itinerary_day_id" :value="pickerDayId">
                        <input type="hidden" name="destination_slug" value="{{ $pd->slug }}">
                        <div class="min-w-0">
                            <p class="truncate text-sm font-semibold text-ink">
                                {{ $pd->official_name }}
                                @if (in_array($pd->id, $savedIds, true))
                                    <span class="ml-1 text-[11px] font-medium text-forest">Saved</span>
                                @endif
                            </p>
                            <p class="text-xs text-ink-muted">{{ $pd->primaryCategory?->name }} · {{ $pd->city?->name }} · {{ $pd->formatted_price }}</p>
                        </div>
                        <button type="submit" class="shrink-0 min-h-9 rounded-md bg-forest px-3 text-xs font-semibold text-white hover:bg-forest-hover cursor-pointer">Add</button>
                    </form>
                @endforeach
            </div>
        </div>
    </div>

    <!-- Custom Activity Entry Dialog -->
    <div x-show="customOpen" x-cloak class="fixed inset-0 z-50 flex items-end justify-center bg-ink/45 p-0 sm:items-center sm:p-5" role="dialog" aria-modal="true" aria-label="Add custom activity" @click.self="customOpen = false">
        <form action="{{ route('trips.activities.store', $trip) }}" method="post" class="composer-shadow w-full max-w-md space-y-3 rounded-t-2xl border border-border-subtle bg-surface p-5 sm:rounded-lg">
            @csrf
            <input type="hidden" name="itinerary_day_id" :value="pickerDayId">
            <div class="flex items-center justify-between">
                <h2 class="font-serif text-xl font-medium text-ink">Add custom entry</h2>
                <button type="button" @click="customOpen = false" class="text-xs text-ink-muted hover:text-ink cursor-pointer">Close</button>
            </div>
            <div>
                <label for="c-title" class="mb-1 block text-xs font-semibold text-ink-muted">Activity name *</label>
                <input id="c-title" name="title" required placeholder="e.g., Ferry transfer to Samal" class="min-h-10 w-full rounded-md border border-border-subtle bg-canvas px-3 text-sm">
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label for="c-cost" class="mb-1 block text-xs font-semibold text-ink-muted">Est. cost (PHP)</label>
                    <input id="c-cost" type="number" min="0" step="1" name="custom_cost_php" placeholder="500" class="min-h-10 w-full rounded-md border border-border-subtle bg-canvas px-3 text-sm">
                </div>
                <div>
                    <label for="c-unit" class="mb-1 block text-xs font-semibold text-ink-muted">Cost basis</label>
                    <select id="c-unit" name="price_unit" class="min-h-10 w-full rounded-md border border-border-subtle bg-canvas px-2 text-xs">
                        <option value="per_group">Per group (total)</option>
                        <option value="per_person">Per person</option>
                    </select>
                </div>
            </div>
            <div>
                <label for="c-notes" class="mb-1 block text-xs font-semibold text-ink-muted">Notes (private)</label>
                <input id="c-notes" name="notes" class="min-h-10 w-full rounded-md border border-border-subtle bg-canvas px-3 text-sm">
            </div>
            <div class="flex justify-end gap-2 pt-2">
                <button type="button" @click="customOpen = false" class="min-h-9 rounded-md border border-border-subtle px-3 text-xs font-medium cursor-pointer">Cancel</button>
                <button type="submit" class="min-h-9 rounded-md bg-forest px-4 text-xs font-semibold text-white hover:bg-forest-hover cursor-pointer">Add entry</button>
            </div>
        </form>
    </div>
</div>
@endsection
