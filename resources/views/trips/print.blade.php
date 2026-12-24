<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>{{ $trip->title }} — Printable Itinerary</title>
    <style>
        body { font-family: system-ui, -apple-system, sans-serif; color: #111; max-width: 800px; margin: 24px auto; padding: 0 20px; line-height: 1.5; }
        h1 { font-family: Georgia, serif; margin: 0 0 4px; }
        .meta { color: #555; font-size: 0.9rem; margin-bottom: 20px; }
        .day { margin-bottom: 24px; page-break-inside: avoid; }
        .day h2 { border-bottom: 1px solid #ccc; padding-bottom: 4px; font-size: 1.15rem; }
        li { margin-bottom: 10px; }
        .no-print { margin-bottom: 16px; }
        @media print { .no-print { display: none; } }
    </style>
</head>
<body>
    <div class="no-print">
        <button onclick="window.print()" type="button">Print / Save as PDF</button>
    </div>
    <h1>{{ $trip->title }}</h1>
    <div class="meta">
        LakbayLink Itinerary
        @if ($trip->travelers_count) · {{ $trip->travelers_count }} travelers @endif
        · Estimated total: {{ \App\Domains\TripPlanning\TripBudgetCalculator::formatRange($budget['total_min_centavos'], $budget['total_max_centavos']) }}
        @if ($budget['is_partial']) (partial estimate) @endif
    </div>
    @foreach ($trip->days as $day)
        <section class="day">
            <h2>{{ $day->title }}</h2>
            <ol>
                @forelse ($day->activities as $act)
                    <li>
                        <strong>{{ $act->title }}</strong>
                        @if ($act->location_text) — {{ $act->location_text }} @endif
                        @if ($act->notes) <br><small>{{ $act->notes }}</small> @endif
                    </li>
                @empty
                    <li>No activities scheduled.</li>
                @endforelse
            </ol>
        </section>
    @endforeach
</body>
</html>
