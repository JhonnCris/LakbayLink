@extends('layouts.admin')

@section('title', 'Visitor Analytics')

@section('content')
@php
    $m = $report['metrics'];
    $range = $report['range'];
@endphp
<div class="space-y-6">
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <h1 class="text-2xl font-semibold text-ink">Visitor analytics</h1>
            <p class="mt-1 text-sm text-ink-muted">
                Privacy-conscious first-party metrics in <strong>{{ $report['timezone'] }}</strong>. Raw IP addresses are never stored.
                @if ($range['is_incomplete'])
                    <span class="ml-1 inline-block rounded border border-amber-300 bg-amber-50 px-1.5 py-0.5 text-[11px] font-medium text-amber-900">Incomplete period</span>
                @endif
            </p>
        </div>

        <a href="{{ route('admin.analytics.export', ['range' => $range['preset'], 'from' => $from, 'to' => $to]) }}" class="inline-flex min-h-10 items-center gap-1.5 rounded-md border border-border-strong bg-surface px-3.5 text-xs font-semibold text-ink hover:border-forest">
            <i class="ph ph-download-simple text-sm" aria-hidden="true"></i>
            Export CSV
        </a>
    </div>

    <form method="get" action="{{ route('admin.analytics') }}" class="flex flex-wrap items-end gap-2 rounded-lg border border-border-subtle bg-surface p-3.5 text-xs">
        <div class="flex flex-wrap gap-1.5">
            @foreach ([
                'today' => 'Today',
                'yesterday' => 'Yesterday',
                '7d' => 'Last 7 days',
                '30d' => 'Last 30 days',
                'this_month' => 'Current month',
                'last_month' => 'Previous month',
            ] as $key => $label)
                <a href="{{ route('admin.analytics', ['range' => $key]) }}" class="inline-flex min-h-9 items-center rounded-md px-3 font-medium {{ $range['preset'] === $key ? 'bg-forest text-white' : 'border border-border-subtle bg-canvas text-ink-muted hover:text-ink' }}">
                    {{ $label }}
                </a>
            @endforeach
        </div>
        <div class="flex flex-wrap items-end gap-2 md:ml-auto">
            <input type="hidden" name="range" value="custom">
            <label class="block">
                <span class="block text-[10px] font-medium text-ink-muted">From</span>
                <input type="date" name="from" value="{{ $from }}" class="min-h-9 rounded-md border border-border-strong bg-canvas px-2 text-xs">
            </label>
            <label class="block">
                <span class="block text-[10px] font-medium text-ink-muted">To</span>
                <input type="date" name="to" value="{{ $to }}" class="min-h-9 rounded-md border border-border-strong bg-canvas px-2 text-xs">
            </label>
            <button type="submit" class="min-h-9 rounded-md bg-forest px-3 font-semibold text-white hover:bg-forest-hover cursor-pointer">Apply</button>
        </div>
    </form>

    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
        @foreach ([
            ['label' => 'Page views', 'value' => $m['page_views'], 'tag' => 'Measured'],
            ['label' => 'Estimated unique visitors', 'value' => $m['unique_visitors_est'], 'tag' => 'Estimated'],
            ['label' => 'Sessions', 'value' => $m['sessions'], 'tag' => 'Measured'],
            ['label' => 'Avg. session duration', 'value' => $m['avg_session_seconds'] !== null ? $m['avg_session_seconds'] . 's' : 'Unavailable', 'tag' => $m['avg_session_seconds'] !== null ? 'Estimated' : 'Single-page / insufficient'],
            ['label' => 'Returning visitors', 'value' => $m['returning_visitors_est'], 'tag' => 'Estimated'],
            ['label' => 'Registered accounts', 'value' => $m['total_users'], 'tag' => 'Measured (+' . $m['new_registrations'] . ' in range)'],
            ['label' => 'Destination views', 'value' => $m['destination_views'], 'tag' => 'Measured'],
            ['label' => 'Zero-result searches', 'value' => $m['zero_result_searches'], 'tag' => 'Measured'],
        ] as $kpi)
            <div class="rounded-lg border border-border-subtle bg-surface p-4">
                <p class="text-xs font-medium text-ink-muted">{{ $kpi['label'] }}</p>
                <p class="mt-1 text-2xl font-semibold text-ink">{{ $kpi['value'] }}</p>
                <p class="mt-0.5 text-[11px] text-ink-muted">{{ $kpi['tag'] }}</p>
            </div>
        @endforeach
    </div>

    <div class="grid gap-4 lg:grid-cols-2">
        <section class="rounded-lg border border-border-subtle bg-surface">
            <div class="border-b border-border-subtle px-5 py-3">
                <h2 class="text-sm font-semibold text-ink">Tourism engagement events</h2>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead class="border-b border-border-subtle text-ink-muted">
                        <tr><th class="px-5 py-2.5 font-medium">Activity</th><th class="px-5 py-2.5 font-medium text-right">Count</th></tr>
                    </thead>
                    <tbody class="divide-y divide-border-subtle">
                        <tr><td class="px-5 py-2.5">Searches</td><td class="px-5 py-2.5 text-right font-medium">{{ $m['searches'] }}</td></tr>
                        <tr><td class="px-5 py-2.5">Recommendation runs</td><td class="px-5 py-2.5 text-right font-medium">{{ $m['recommendations'] }}</td></tr>
                        <tr><td class="px-5 py-2.5">Destination comparisons</td><td class="px-5 py-2.5 text-right font-medium">{{ $m['comparisons'] }}</td></tr>
                        <tr><td class="px-5 py-2.5">Saved destinations</td><td class="px-5 py-2.5 text-right font-medium">{{ $m['saves'] }}</td></tr>
                        <tr><td class="px-5 py-2.5">Trips created</td><td class="px-5 py-2.5 text-right font-medium">{{ $m['trips_created'] }}</td></tr>
                        <tr><td class="px-5 py-2.5">Active authenticated users</td><td class="px-5 py-2.5 text-right font-medium">{{ $m['active_auth_users'] }}</td></tr>
                    </tbody>
                </table>
            </div>
        </section>

        <section class="rounded-lg border border-border-subtle bg-surface">
            <div class="border-b border-border-subtle px-5 py-3">
                <h2 class="text-sm font-semibold text-ink">Tourism demand intelligence</h2>
            </div>
            <div class="p-5 text-xs space-y-2">
                @forelse ($report['demand_suggestions'] as $tip)
                    <p class="flex items-start gap-2 text-ink">
                        <i class="ph ph-lightbulb text-forest mt-0.5 shrink-0" aria-hidden="true"></i>
                        <span>{{ $tip }}</span>
                    </p>
                @empty
                    <p class="text-ink-muted">No actionable demand gaps detected in this reporting period.</p>
                @endforelse
            </div>
        </section>
    </div>

    <div class="grid gap-4 lg:grid-cols-2">
        <section class="rounded-lg border border-border-subtle bg-surface">
            <div class="border-b border-border-subtle px-5 py-3"><h2 class="text-sm font-semibold text-ink">Most viewed pages</h2></div>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead class="border-b border-border-subtle text-ink-muted"><tr><th class="px-5 py-2.5 font-medium">Path</th><th class="px-5 py-2.5 font-medium text-right">Views</th></tr></thead>
                    <tbody class="divide-y divide-border-subtle">
                        @forelse ($report['top_pages'] as $row)
                            <tr><td class="px-5 py-2.5 font-mono text-[11px]">{{ $row->path }}</td><td class="px-5 py-2.5 text-right font-medium">{{ $row->views }}</td></tr>
                        @empty
                            <tr><td colspan="2" class="px-5 py-6 text-center text-ink-muted">No page views recorded for this period.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        <section class="rounded-lg border border-border-subtle bg-surface">
            <div class="border-b border-border-subtle px-5 py-3"><h2 class="text-sm font-semibold text-ink">Devices &amp; browsers</h2></div>
            <div class="p-5 grid gap-4 sm:grid-cols-2 text-xs">
                <div>
                    <p class="font-semibold text-ink mb-2">Devices</p>
                    @forelse ($report['devices'] as $d)
                        <div class="flex justify-between py-1 border-b border-border-subtle"><span>{{ ucfirst($d->device_category) }}</span><span class="font-medium">{{ $d->total }}</span></div>
                    @empty
                        <p class="text-ink-muted">No session data.</p>
                    @endforelse
                </div>
                <div>
                    <p class="font-semibold text-ink mb-2">Browsers</p>
                    @forelse ($report['browsers'] as $b)
                        <div class="flex justify-between py-1 border-b border-border-subtle"><span>{{ $b->browser_category }}</span><span class="font-medium">{{ $b->total }}</span></div>
                    @empty
                        <p class="text-ink-muted">No session data.</p>
                    @endforelse
                </div>
            </div>
        </section>
    </div>

    <section class="rounded-lg border border-border-subtle bg-surface">
        <div class="border-b border-border-subtle px-5 py-3"><h2 class="text-sm font-semibold text-ink">Zero-result searches (sanitized)</h2></div>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="border-b border-border-subtle text-ink-muted"><tr><th class="px-5 py-2.5 font-medium">Query</th><th class="px-5 py-2.5 font-medium text-right">Count</th></tr></thead>
                <tbody class="divide-y divide-border-subtle">
                    @forelse ($report['zero_result_searches'] as $zr)
                        <tr><td class="px-5 py-2.5">{{ $zr->search_query }}</td><td class="px-5 py-2.5 text-right font-medium">{{ $zr->total }}</td></tr>
                    @empty
                        <tr><td colspan="2" class="px-5 py-6 text-center text-ink-muted">No zero-result searches recorded.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
</div>
@endsection
