@extends('layouts.admin')

@section('title', 'Resource Usage')

@section('content')
<div class="space-y-6">
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <h1 class="text-2xl font-semibold text-ink">Free-tier resource usage</h1>
            <p class="mt-1 text-sm text-ink-muted">
                Monitoring LakbayLink's <strong>₱0/month</strong> target stack. Provisional limits are editable below and clearly distinguish measured vs. unavailable provider data.
            </p>
        </div>

        <form method="post" action="{{ route('admin.resources.snapshot') }}">
            @csrf
            <button type="submit" class="inline-flex min-h-10 items-center gap-1.5 rounded-md bg-forest px-3.5 text-xs font-semibold text-white hover:bg-forest-hover cursor-pointer">
                <i class="ph ph-camera text-sm" aria-hidden="true"></i>
                Capture snapshot
            </button>
        </form>
    </div>

    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <div class="rounded-lg border border-border-subtle bg-surface p-4">
            <p class="text-xs font-medium text-ink-muted">Configured monthly cost</p>
            <p class="mt-1 text-2xl font-semibold text-ink">₱{{ number_format($overview['cost']['configured_monthly_php'], 2) }}</p>
            <p class="mt-0.5 text-[11px] text-ink-muted">Actual billed cost: unavailable</p>
        </div>
        <div class="rounded-lg border border-border-subtle bg-surface p-4">
            <p class="text-xs font-medium text-ink-muted">Active warnings</p>
            <p class="mt-1 text-2xl font-semibold text-ink">{{ count($overview['warnings']) }}</p>
            <p class="mt-0.5 text-[11px] text-ink-muted">Thresholds: 70 / 85 / 95 / 100%</p>
        </div>
        <div class="rounded-lg border border-border-subtle bg-surface p-4">
            <p class="text-xs font-medium text-ink-muted">Collection jobs</p>
            <p class="mt-1 text-2xl font-semibold text-ink">{{ $overview['app']['jobs_total'] }}</p>
            <p class="mt-0.5 text-[11px] text-ink-muted">{{ $overview['app']['jobs_failed'] }} failed · {{ $overview['app']['pending_queue'] }} pending review</p>
        </div>
        <div class="rounded-lg border border-border-subtle bg-surface p-4">
            <p class="text-xs font-medium text-ink-muted">Database ({{ strtoupper($overview['database']['driver']) }})</p>
            <p class="mt-1 text-2xl font-semibold text-ink">{{ $overview['database']['size_mb'] !== null ? $overview['database']['size_mb'] . ' MB' : 'Unavailable' }}</p>
            <p class="mt-0.5 text-[11px] text-ink-muted">{{ $overview['database']['analytics_events_count'] }} analytics event(s)</p>
        </div>
    </div>

    <section class="rounded-lg border border-border-subtle bg-surface">
        <div class="border-b border-border-subtle px-5 py-3 flex items-center justify-between">
            <h2 class="text-sm font-semibold text-ink">Monitored quotas &amp; metrics</h2>
            <span class="text-[11px] text-ink-muted">Captured: {{ $overview['captured_at'] }}</span>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="border-b border-border-subtle text-ink-muted">
                    <tr>
                        <th class="px-4 py-2.5 font-medium">Metric</th>
                        <th class="px-4 py-2.5 font-medium">Used / Allowance</th>
                        <th class="px-4 py-2.5 font-medium">Utilization</th>
                        <th class="px-4 py-2.5 font-medium">Source type</th>
                        <th class="px-4 py-2.5 font-medium">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-border-subtle">
                    @foreach ($overview['metrics'] as $m)
                        @php
                            $badgeClass = match ($m['warning_level']) {
                                'normal' => 'bg-forest-soft text-forest-soft-ink',
                                'approaching' => 'bg-amber-50 text-amber-900 border border-amber-200',
                                'high', 'critical', 'limit_reached' => 'bg-red-50 text-red-800 border border-red-200',
                                default => 'bg-canvas text-ink-muted border border-border-subtle',
                            };
                        @endphp
                        <tr>
                            <td class="px-4 py-3">
                                <p class="font-medium text-ink">{{ $m['label'] }}</p>
                                <p class="text-[11px] text-ink-muted">{{ $m['source'] }}</p>
                            </td>
                            <td class="px-4 py-3 whitespace-nowrap">
                                {{ $m['used'] !== null ? $m['used'] : 'Unavailable' }} / {{ $m['allowance'] }} {{ $m['unit'] }}
                            </td>
                            <td class="px-4 py-3 whitespace-nowrap">
                                {{ $m['utilization_pct'] !== null ? $m['utilization_pct'] . '%' : '—' }}
                            </td>
                            <td class="px-4 py-3 whitespace-nowrap">{{ str_replace('_', ' ', $m['measurement_type']) }}</td>
                            <td class="px-4 py-3 whitespace-nowrap">
                                <span class="inline-block rounded px-2 py-0.5 text-[11px] font-medium {{ $badgeClass }}">{{ str_replace('_', ' ', ucfirst($m['warning_level'])) }}</span>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </section>

    <section class="rounded-lg border border-border-subtle bg-surface">
        <div class="border-b border-border-subtle px-5 py-3">
            <h2 class="text-sm font-semibold text-ink">Configurable provider plans &amp; free-tier allowances</h2>
        </div>
        <div class="divide-y divide-border-subtle">
            @foreach ($overview['configs'] as $cfg)
                <form method="post" action="{{ route('admin.resources.config', $cfg->service_key) }}" class="p-4 grid gap-3 sm:grid-cols-6 items-end text-xs">
                    @csrf
                    <div class="sm:col-span-2">
                        <p class="font-semibold text-ink">{{ $cfg->service_name }}</p>
                        @if ($cfg->official_url)
                            <a href="{{ $cfg->official_url }}" target="_blank" rel="noopener noreferrer" class="text-[11px] text-forest hover:underline">Open provider dashboard</a>
                        @endif
                        <input name="plan_name" value="{{ $cfg->plan_name }}" aria-label="{{ $cfg->service_name }} plan name" required class="mt-1 min-h-9 w-full rounded border border-border-strong bg-canvas px-2 text-xs">
                    </div>
                    <label>
                        <span class="block text-[10px] text-ink-muted">Monthly ({{ $cfg->measurement_unit }})</span>
                        <input type="number" step="0.01" name="monthly_allowance" value="{{ $cfg->monthly_allowance }}" class="min-h-9 w-full rounded border border-border-strong bg-canvas px-2 text-xs">
                    </label>
                    <label>
                        <span class="block text-[10px] text-ink-muted">Daily / Storage MB</span>
                        <input type="number" step="0.01" name="{{ $cfg->storage_allowance_mb !== null ? 'storage_allowance_mb' : 'daily_allowance' }}" value="{{ $cfg->storage_allowance_mb ?? $cfg->daily_allowance }}" class="min-h-9 w-full rounded border border-border-strong bg-canvas px-2 text-xs">
                    </label>
                    <label>
                        <span class="block text-[10px] text-ink-muted">Cost (PHP/mo)</span>
                        <input type="number" step="0.01" name="monthly_cost_php" value="{{ number_format($cfg->monthly_cost_centavos / 100, 2, '.', '') }}" required class="min-h-9 w-full rounded border border-border-strong bg-canvas px-2 text-xs">
                    </label>
                    <input type="hidden" name="warn_approaching_pct" value="{{ $cfg->warn_approaching_pct }}">
                    <input type="hidden" name="warn_high_pct" value="{{ $cfg->warn_high_pct }}">
                    <input type="hidden" name="warn_critical_pct" value="{{ $cfg->warn_critical_pct }}">
                    <input type="hidden" name="notes" value="{{ $cfg->notes }}">
                    <button type="submit" class="min-h-9 rounded-md border border-border-strong bg-canvas px-3 font-semibold text-ink hover:border-forest cursor-pointer">Save</button>
                </form>
            @endforeach
        </div>
    </section>
</div>
@endsection
