@extends('layouts.app')

@section('title', 'My trips — LakbayLink')

@section('content')
<div class="lakbay-container py-8" x-data="{ createOpen: false, mergeNotice: sessionStorage.getItem('lakbay_merge_notice') || '' }">
    <div x-show="mergeNotice" x-cloak class="mb-5 flex items-center justify-between gap-3 rounded-lg border border-forest/30 bg-surface px-4 py-3 text-sm text-forest">
        <div class="flex items-center gap-2">
            <i class="ph ph-check-circle text-base shrink-0" aria-hidden="true"></i>
            <span x-text="mergeNotice"></span>
        </div>
        <button type="button" @click="mergeNotice = ''; sessionStorage.removeItem('lakbay_merge_notice')" class="text-xs font-medium text-ink-muted hover:text-ink cursor-pointer" aria-label="Dismiss">&times;</button>
    </div>
    <div class="mb-6 flex flex-wrap items-end justify-between gap-4">
        <div>
            <h1 class="font-serif text-3xl font-medium text-ink">{{ __('lakbay.trips.workspace_title') }}</h1>
            <p class="mt-1 text-sm text-ink-muted">{{ __('lakbay.trips.workspace_subtitle') }}</p>
        </div>
        <button type="button" @click="createOpen = !createOpen" class="inline-flex min-h-11 items-center gap-2 rounded-md bg-forest px-4 text-sm font-semibold text-white hover:bg-forest-hover cursor-pointer">
            <i class="ph ph-plus text-base" aria-hidden="true"></i>
            <span>{{ __('lakbay.trips.new_trip_title') }}</span>
        </button>
    </div>

    <!-- Minimal Quick Trip Creation (only name required!) -->
    <form action="{{ route('trips.store') }}" method="post" x-show="createOpen" x-cloak class="mb-6 rounded-lg border border-border-strong bg-surface p-5">
        @csrf
        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <div class="sm:col-span-2">
                <label for="trip-title" class="mb-1 block text-xs font-semibold text-ink-muted">Trip name *</label>
                <input id="trip-title" name="title" required placeholder="e.g., Weekend in Samal" class="min-h-11 w-full rounded-md border border-border-strong bg-canvas px-3 text-sm">
            </div>
            <div>
                <label for="trip-travelers" class="mb-1 block text-xs font-semibold text-ink-muted">Travelers (optional)</label>
                <input id="trip-travelers" type="number" min="1" max="50" name="travelers_count" placeholder="2" class="min-h-11 w-full rounded-md border border-border-subtle bg-canvas px-3 text-sm">
            </div>
            <div>
                <label for="trip-budget" class="mb-1 block text-xs font-semibold text-ink-muted">Budget PHP (optional)</label>
                <input id="trip-budget" type="number" min="0" step="1" name="budget_limit_php" placeholder="5000" class="min-h-11 w-full rounded-md border border-border-subtle bg-canvas px-3 text-sm">
            </div>
        </div>
        <div class="mt-4 flex justify-end gap-2">
            <button type="button" @click="createOpen = false" class="min-h-10 rounded-md border border-border-subtle px-4 text-xs font-medium text-ink-muted cursor-pointer">Cancel</button>
            <button type="submit" class="min-h-10 rounded-md bg-forest px-4 text-xs font-semibold text-white hover:bg-forest-hover cursor-pointer">Create trip</button>
        </div>
    </form>

    @if ($trips->isEmpty())
        <div class="rounded-lg border border-border-subtle bg-surface p-10 text-center">
            <i class="ph ph-compass text-3xl text-ink-muted" aria-hidden="true"></i>
            <h2 class="mt-2 font-serif text-xl font-medium text-ink">Plan your first getaway</h2>
            <p class="mt-1 text-sm text-ink-muted">Start with just a trip name — dates, rooms, and budgets can be added anytime.</p>
            <button type="button" @click="createOpen = true" class="mt-4 inline-flex min-h-11 items-center rounded-md bg-forest px-5 text-sm font-semibold text-white hover:bg-forest-hover cursor-pointer">Create a trip</button>
        </div>
    @else
        <div class="grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
            @foreach ($trips as $trip)
                @php($sum = $trip->getAttribute('budget_summary'))
                <article class="flex flex-col justify-between rounded-lg border border-border-subtle bg-surface p-5 {{ $trip->is_archived ? 'opacity-70' : '' }}">
                    <div>
                        <div class="flex items-center justify-between gap-2 text-xs text-ink-muted">
                            <span>{{ $trip->days->count() }} {{ \Illuminate\Support\Str::plural('day', $trip->days->count()) }} · {{ $trip->isActivelyShared() ? 'Shared link' : 'Private' }}</span>
                            @if ($trip->is_archived)
                                <span class="rounded bg-surface-warm px-2 py-0.5 font-medium">Archived</span>
                            @endif
                        </div>
                        <h2 class="mt-1.5 font-serif text-xl font-medium text-ink">
                            <a href="{{ route('trips.show', $trip) }}" class="hover:text-forest">{{ $trip->title }}</a>
                        </h2>
                        <p class="mt-2 text-sm text-ink-muted">
                            Est. {{ \App\Domains\TripPlanning\TripBudgetCalculator::formatRange($sum['total_min_centavos'], $sum['total_max_centavos']) }}
                            @if ($sum['is_partial']) <span class="text-xs">(partial)</span> @endif
                        </p>
                    </div>

                    <div class="mt-5 flex flex-wrap items-center gap-3 border-t border-border-subtle pt-3 text-xs">
                        <a href="{{ route('trips.show', $trip) }}" class="font-semibold text-forest hover:underline">Open plan</a>
                        <form action="{{ route('trips.duplicate', $trip) }}" method="post">
                            @csrf
                            <button type="submit" class="text-ink-muted hover:text-ink cursor-pointer">Duplicate</button>
                        </form>
                        <form action="{{ route('trips.archive', $trip) }}" method="post">
                            @csrf
                            <button type="submit" class="text-ink-muted hover:text-ink cursor-pointer">{{ $trip->is_archived ? 'Restore' : 'Archive' }}</button>
                        </form>
                    </div>
                </article>
            @endforeach
        </div>
    @endif
</div>

<script>
document.addEventListener('DOMContentLoaded', async () => {
    const key = 'lakbay_guest_trips_v1';
    const raw = localStorage.getItem(key);
    if (!raw) return;

    let drafts = [];
    try {
        drafts = JSON.parse(raw);
    } catch (e) {
        return;
    }

    if (!Array.isArray(drafts) || drafts.length === 0) return;
    const validDrafts = drafts.filter((d) => (d.title || '').trim() !== '');
    if (validDrafts.length === 0) return;

    try {
        const res = await fetch('{{ route('trips.merge') }}', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '',
            },
            body: JSON.stringify({ trips: validDrafts }),
        });
        if (res.ok) {
            const data = await res.json();
            if (data.merged > 0 && localStorage.getItem(key) === raw) {
                const imported = new Set(data.merged_indexes.map(index => validDrafts[index]));
                const remaining = drafts.filter(draft => !imported.has(draft));
                if (remaining.length) {
                    localStorage.setItem(key, JSON.stringify(remaining));
                } else {
                    localStorage.removeItem(key);
                }
                const label = data.merged === 1 ? '1 guest trip draft saved to your account.' : `${data.merged} guest trip drafts saved to your account.`;
                sessionStorage.setItem('lakbay_merge_notice', label);
                window.location.reload();
            }
        }
    } catch (e) {
        // Keep local draft intact if network fails
    }
});
</script>
@endsection
