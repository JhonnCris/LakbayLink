@extends('layouts.admin')

@section('title', 'Resource Usage')

@section('content')
<div class="space-y-6">
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <h1 class="text-2xl font-semibold text-ink">Free-tier resource usage</h1>
            <p class="mt-1 text-sm text-ink-muted">
                Check storage, daily maintenance and service limits. Times are in Philippine time.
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

    @php
        $failed = $lastRun?->action === 'maintenance.snapshot-resources.failed';
        $late = !$lastSuccess || $lastSuccess->lt(now()->subHours(36));
        $issues = count($overview['warnings']) + (int) ($failed || $late) + (int) ($overdue > 0);
        $used = $storage['used'];
        $pct = $storage['utilization_pct'];
        $warning = !in_array($storage['warning_level'], ['normal','unavailable'], true);
    @endphp
    <section aria-label="System health" class="overflow-hidden rounded-lg border border-border-subtle bg-surface">
        <div class="flex flex-wrap items-center justify-between gap-2 bg-evergreen px-5 py-4 text-white">
            <h2 class="flex items-center gap-2 font-semibold"><i class="ph ph-pulse text-xl" aria-hidden="true"></i>System health</h2>
            <span class="text-sm">{{ $issues }} active {{ $issues === 1 ? 'warning' : 'warnings' }} · Checked {{ now('Asia/Manila')->format('g:i A') }}</span>
        </div>
        <div class="grid lg:grid-cols-2">
            <div class="space-y-3 border-b border-border-subtle p-5 lg:border-r lg:border-b-0">
                <h3 class="flex items-center gap-2 font-semibold"><i class="ph ph-database text-xl text-forest" aria-hidden="true"></i>Database storage</h3>
                @if($pct !== null)
                    <div class="flex flex-wrap items-baseline justify-between gap-1">
                        <p><strong class="text-2xl">{{ number_format($used, 2) }}</strong> / {{ number_format($storage['allowance']) }} MB</p>
                        <span class="font-semibold {{ $warning ? 'text-red-800' : 'text-forest' }}">{{ $pct }}% used</span>
                    </div>
                    <progress aria-label="Database storage used" class="block h-3 w-full overflow-hidden rounded-full [&::-webkit-progress-bar]:bg-canvas {{ $warning ? '[&::-webkit-progress-value]:bg-red-700' : '[&::-webkit-progress-value]:bg-forest' }}" max="100" value="{{ min(100,$pct) }}"></progress>
                    <p class="text-sm">{{ number_format(max(0,$storage['allowance']-$used),2) }} MB remaining against the configured limit.</p>
                    @if($previous)
                        <p class="text-sm text-ink-muted">{{ sprintf('%+.2f', $used-$previous->used_value) }} MB since {{ \Illuminate\Support\Carbon::parse($previous->captured_at)->tz('Asia/Manila')->format('M j, g:i A') }}</p>
                    @endif
                    <p class="text-xs text-ink-muted">This database only. Check Neon for total project usage.</p>
                @else
                    <p class="text-sm">Storage measurement unavailable.</p>
                @endif
            </div>
            <div class="divide-y divide-border-subtle px-5 text-sm">
                <div class="py-4">
                    <div class="flex flex-wrap justify-between gap-2 font-semibold"><h3>Daily snapshot</h3>
                        <span class="{{ $failed || $late ? 'text-red-800' : 'text-forest' }}">{{ $failed ? 'Last run failed' : ($late ? ($lastSuccess ? 'Overdue' : 'No record') : 'Up to date') }}</span>
                    </div>
                    <p class="mt-1 text-ink-muted">Last success · {{ $lastSuccess?->tz('Asia/Manila')->format('M j, g:i A') ?? 'None recorded' }}</p>
                    @if($failed || $late)<a class="inline-block py-2 text-forest underline" href="https://github.com/JhonnCris/LakbayLink/actions/workflows/maintenance.yml">Check maintenance runs</a>@endif
                </div>
                <div class="py-4">
                    <div class="flex flex-wrap justify-between gap-2 font-semibold"><h3>Travel Circles cleanup</h3><span class="{{ $overdue ? 'text-red-800' : 'text-forest' }}">{{ $overdue === null ? 'Not monitored' : $overdue.' overdue' }}</span></div>
                    <p class="mt-1 text-ink-muted">Location records still present 90 minutes after expiry.</p>
                </div>
                <div class="flex flex-wrap justify-between gap-2 py-4"><span>Configured monthly cost</span><strong>₱{{ number_format($overview['cost']['configured_monthly_php'], 2) }}</strong></div>
            </div>
        </div>
    </section>
    @foreach($overview['warnings'] as $metric)
        <p role="alert" class="rounded-lg border border-amber-300 bg-amber-50 p-4 text-sm text-amber-950"><strong>{{ $metric['label'] }} · {{ $metric['utilization_pct'] }}% used</strong> {{ $metric['recommendation'] }}</p>
    @endforeach
    <div class="flex flex-wrap justify-between gap-3 text-sm text-ink-muted">
        <span>Collection jobs · {{ $overview['app']['jobs_total'] }} total · {{ $overview['app']['jobs_failed'] }} failed · {{ $overview['app']['pending_queue'] }} pending review</span>
        <a class="font-medium text-forest underline" href="https://dash.cloudflare.com/">Check Cloudflare runs</a>
    </div>

    <section class="rounded-lg border border-border-subtle bg-surface">
        <div class="border-b border-border-subtle px-5 py-3 flex items-center justify-between">
            <h2 class="text-sm font-semibold text-ink">Monitored quotas &amp; metrics</h2>
            <span class="text-[11px] text-ink-muted">Unavailable values need a provider check</span>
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
                            <a href="{{ $cfg->service_key === 'neon_postgres' ? 'https://console.neon.tech/' : $cfg->official_url }}" target="_blank" rel="noopener noreferrer" class="text-[11px] text-forest hover:underline">Open provider dashboard</a>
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
