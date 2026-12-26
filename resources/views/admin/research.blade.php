@extends('layouts.admin')

@section('title', 'Research & Data Completeness')

@section('content')
<div class="space-y-6">
    <div class="flex flex-wrap items-start justify-between gap-4">
        <div>
            <h1 class="text-2xl font-semibold text-ink">Research &amp; data completeness</h1>
            <p class="mt-1 text-sm text-ink-muted">API-independent catalog metrics across real destinations only (sample data excluded). Stale threshold: {{ $metrics['stale_threshold_days'] }} days.</p>
        </div>
        <a class="text-forest underline" href="{{ route('admin.photos') }}">Review photography</a>
        <a class="text-forest underline" href="{{ route('admin.research.import') }}">Import drafts</a>
        <form method="POST" action="{{ route('admin.research.export') }}">
            @csrf
            <button type="submit" class="inline-flex min-h-10 items-center gap-2 rounded-md bg-forest px-4 text-sm font-medium text-white hover:bg-evergreen">
                <i class="ph ph-export text-base" aria-hidden="true"></i>
                <span>Export research backlog</span>
            </button>
        </form>
    </div>

    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
        @foreach ([
            ['label' => 'Real destinations', 'value' => $metrics['total_real'], 'sub' => $metrics['published'] . ' published · ' . $metrics['draft'] . ' draft · ' . $metrics['archived'] . ' archived'],
            ['label' => 'Planning milestone', 'value' => $metrics['published'] . ' / ' . $totalTarget, 'sub' => max(0, $totalTarget - $metrics['published']) . ' remaining to target'],
            ['label' => 'Authorized photos', 'value' => $metrics['authorized_photos'], 'sub' => $storage['destinations_files'] . ' dest · ' . $storage['collections_files'] . ' regional (' . round(($storage['destinations_bytes'] + $storage['collections_bytes']) / 1048576, 2) . ' MB)'],
            ['label' => 'Evidence alerts', 'value' => $metrics['disputed_or_conflicting'] + $metrics['stale_evidence'], 'sub' => $metrics['disputed_or_conflicting'] . ' disputed · ' . $metrics['stale_evidence'] . ' stale'],
        ] as $card)
            <div class="rounded-lg border border-border-subtle bg-surface p-4">
                <p class="text-xs font-medium text-ink-muted">{{ $card['label'] }}</p>
                <p class="mt-1 text-2xl font-semibold text-ink">{{ $card['value'] }}</p>
                <p class="mt-0.5 text-[11px] text-ink-muted">{{ $card['sub'] }}</p>
            </div>
        @endforeach
    </div>

    <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
        <section class="rounded-lg border border-border-subtle bg-surface">
            <div class="border-b border-border-subtle px-5 py-3.5">
                <h2 class="text-sm font-semibold text-ink">Category distribution vs planning targets</h2>
            </div>
            <div class="overflow-x-auto" tabindex="0" role="region" aria-label="Category distribution">
                <table class="w-full text-left text-xs">
                    <thead class="border-b border-border-subtle text-ink-muted">
                        <tr>
                            <th class="px-5 py-2.5 font-medium">Category</th>
                            <th class="px-3 py-2.5 font-medium">Campaign</th>
                            <th class="px-3 py-2.5 font-medium text-right">Pub</th>
                            <th class="px-3 py-2.5 font-medium text-right">Draft</th>
                            <th class="px-3 py-2.5 font-medium text-right">Target</th>
                            <th class="px-5 py-2.5 font-medium text-right">Gap</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-border-subtle">
                        @foreach ($categoryDistribution as $row)
                            <tr>
                                <td class="px-5 py-2.5 font-medium text-ink">{{ $row['slug'] }}</td>
                                <td class="px-3 py-2.5 text-ink-muted">{{ $row['campaign_id'] }}</td>
                                <td class="px-3 py-2.5 text-right font-semibold text-ink">{{ $row['published'] }}</td>
                                <td class="px-3 py-2.5 text-right text-ink-muted">{{ $row['draft'] }}</td>
                                <td class="px-3 py-2.5 text-right text-ink-muted">{{ $row['target'] }}</td>
                                <td class="px-5 py-2.5 text-right text-ink-muted">{{ $row['gap'] }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>

        <section class="rounded-lg border border-border-subtle bg-surface">
            <div class="border-b border-border-subtle px-5 py-3.5">
                <h2 class="text-sm font-semibold text-ink">Measured field completeness ({{ $metrics['total_real'] }} real records)</h2>
            </div>
            <div class="grid gap-3 p-5 sm:grid-cols-2 text-xs">
                @foreach ([
                    ['label' => 'Operator website on file', 'count' => $metrics['official_website']],
                    ['label' => 'Contact phone', 'count' => $metrics['contact_phone']],
                    ['label' => 'Contact email', 'count' => $metrics['contact_email']],
                    ['label' => 'Verified coordinates', 'count' => $metrics['verified_coordinates']],
                    ['label' => 'Estimated pricing', 'count' => $metrics['estimated_pricing']],
                    ['label' => 'Confirmed pricing', 'count' => $metrics['confirmed_pricing']],
                    ['label' => 'Confirmed operating hours', 'count' => $metrics['confirmed_hours']],
                    ['label' => 'Mapped amenities', 'count' => $metrics['amenities_mapped']],
                    ['label' => 'Authorized photos', 'count' => $metrics['authorized_photos']],
                    ['label' => 'Visitor policies', 'count' => $metrics['visitor_policies']],
                    ['label' => 'Accessibility notes', 'count' => $metrics['accessibility_notes']],
                    ['label' => 'Transportation guidance', 'count' => $metrics['transportation_guidance']],
                    ['label' => 'Source observations', 'count' => $metrics['source_observations']],
                ] as $field)
                    <div class="flex items-center justify-between rounded border border-border-subtle px-3 py-2">
                        <span class="text-ink-muted">{{ $field['label'] }}</span>
                        <span class="font-semibold text-ink">{{ $field['count'] }}</span>
                    </div>
                @endforeach
            </div>
            <div class="border-t border-border-subtle px-5 py-3 text-[11px] text-ink-muted flex flex-wrap gap-4">
                <span>Davao City: <strong class="text-ink">{{ $cityStats['davao-city']['published'] }}</strong> pub / {{ $cityStats['davao-city']['draft'] }} draft</span>
                <span>Samal Island: <strong class="text-ink">{{ $cityStats['samal-island']['published'] }}</strong> pub / {{ $cityStats['samal-island']['draft'] }} draft</span>
            </div>
        </section>
    </div>

    <div class="grid gap-6 lg:grid-cols-2">
        <section class="rounded-lg border border-border-subtle bg-surface">
            <div class="border-b border-border-subtle px-5 py-3.5 flex items-center justify-between">
                <h2 class="text-sm font-semibold text-ink">Disputed / conflicting evidence ({{ count($disputedItems) }})</h2>
                <a href="{{ route('admin.queue') }}" class="text-xs font-medium text-forest hover:underline">Open queue</a>
            </div>
            <ul class="divide-y divide-border-subtle text-xs">
                @forelse ($disputedItems as $item)
                    <li class="flex items-center justify-between px-5 py-2.5">
                        <span class="font-medium text-ink">{{ $item['official_name'] }}</span>
                        <span class="text-ink-muted">{{ $item['category'] }} · {{ $item['publication_status'] }}</span>
                    </li>
                @empty
                    <li class="px-5 py-5 text-center text-ink-muted">No disputed destination records.</li>
                @endforelse
            </ul>
        </section>

        <section class="rounded-lg border border-border-subtle bg-surface">
            <div class="border-b border-border-subtle px-5 py-3.5">
                <h2 class="text-sm font-semibold text-ink">Research coordination files</h2>
            </div>
            <ul class="divide-y divide-border-subtle text-xs">
                @foreach ($exportsStatus as $file)
                    <li class="flex flex-wrap items-center justify-between px-5 py-2.5 gap-x-3 gap-y-1">
                        <code class="wrap-anywhere text-[11px] text-ink">{{ $file['name'] }}</code>
                        <span class="shrink-0 text-ink-muted">
                            @if ($file['exists'])
                                {{ $file['size_kb'] }} KB · {{ $file['updated_at'] }}
                            @else
                                Not exported yet
                            @endif
                        </span>
                    </li>
                @endforeach
            </ul>
        </section>
    </div>

    <section class="rounded-lg border border-border-subtle bg-surface">
        <div class="border-b border-border-subtle px-5 py-3.5">
            <h2 class="text-sm font-semibold text-ink">Completed research imports from files</h2>
        </div>
        <div class="overflow-x-auto" tabindex="0" role="region" aria-label="Completed research imports">
            <table class="w-full text-left text-xs">
                <thead class="border-b border-border-subtle text-ink-muted">
                    <tr>
                        <th class="px-5 py-2.5 font-medium">Report</th>
                        <th class="px-3 py-2.5 font-medium">Dataset</th>
                        <th class="px-3 py-2.5 font-medium text-right">Proc</th>
                        <th class="px-3 py-2.5 font-medium text-right">Ins</th>
                        <th class="px-3 py-2.5 font-medium text-right">Pub</th>
                        <th class="px-3 py-2.5 font-medium text-right">Hold</th>
                        <th class="px-3 py-2.5 font-medium text-right">Media</th>
                        <th class="px-5 py-2.5 font-medium text-right">Conflicts</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-border-subtle">
                    @forelse ($recentReports as $rep)
                        <tr>
                            <td class="px-5 py-2.5 font-medium text-ink">{{ $rep['file'] }}</td>
                            <td class="px-3 py-2.5 text-ink-muted">{{ $rep['dataset_file'] }}</td>
                            <td class="px-3 py-2.5 text-right">{{ $rep['processed'] }}</td>
                            <td class="px-3 py-2.5 text-right">{{ $rep['inserted'] }}</td>
                            <td class="px-3 py-2.5 text-right font-semibold text-ink">{{ $rep['published'] }}</td>
                            <td class="px-3 py-2.5 text-right text-ink-muted">{{ $rep['withheld_draft'] }}</td>
                            <td class="px-3 py-2.5 text-right text-ink-muted">{{ $rep['media_manifest_items'] }}</td>
                            <td class="px-5 py-2.5 text-right text-ink-muted">{{ $rep['conflicts_flagged'] }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="px-5 py-6 text-center text-ink-muted">No import reports found in research/reports/.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
</div>
@endsection
