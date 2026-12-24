@extends('layouts.app')

@section('title', $trip->title . ' (Shared Itinerary) — LakbayLink')

@section('content')
<div class="lakbay-container py-8">
    <div class="mx-auto max-w-3xl space-y-6">
        <div class="border-b border-border-subtle pb-4">
            <span class="text-xs font-semibold uppercase tracking-[0.06em] text-forest">Read-only shared itinerary</span>
            <h1 class="mt-1 font-serif text-3xl font-medium text-ink">{{ $trip->title }}</h1>
            @if ($trip->travelers_count)
                <p class="mt-1 text-sm text-ink-muted">{{ $trip->travelers_count }} {{ \Illuminate\Support\Str::plural('traveler', $trip->travelers_count) }}</p>
            @endif
        </div>

        @if ($budget)
            <div class="rounded-lg border border-border-subtle bg-surface p-4 text-sm">
                <span class="text-ink-muted">Estimated total:</span>
                <strong class="ml-1 text-ink">{{ \App\Domains\TripPlanning\TripBudgetCalculator::formatRange($budget['total_min_centavos'], $budget['total_max_centavos']) }}</strong>
                @if ($budget['is_partial']) <span class="text-xs text-ink-muted">(partial estimate)</span> @endif
            </div>
        @endif

        @foreach ($trip->days as $day)
            <section class="rounded-lg border border-border-subtle bg-surface p-5">
                <h2 class="mb-3 font-serif text-xl font-medium text-ink">{{ $day->title }}</h2>
                <ol class="space-y-2.5">
                    @forelse ($day->activities as $act)
                        <li class="rounded-md border border-border-subtle bg-canvas p-3">
                            <p class="text-sm font-semibold text-ink">{{ $act->title }}</p>
                            @if ($act->location_text)
                                <p class="text-xs text-ink-muted">{{ $act->location_text }}</p>
                            @endif
                            @if ($trip->share_include_notes && $act->notes)
                                <p class="mt-1 text-xs text-ink-muted">{{ $act->notes }}</p>
                            @endif
                        </li>
                    @empty
                        <li class="text-sm text-ink-muted">No activities scheduled.</li>
                    @endforelse
                </ol>
            </section>
        @endforeach
    </div>
</div>
@endsection
