<?php

namespace App\Domains\Administration;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AnalyticsAndResourcesController extends Controller
{
    public function __construct(
        private readonly VisitorAnalyticsService $analytics,
        private readonly ResourceMonitoringService $resources,
        private readonly AuditLogger $audit,
    ) {}

    public function analytics(Request $request): View
    {
        $preset = (string) $request->query('range', '7d');
        $from = $request->query('from') ? (string) $request->query('from') : null;
        $to = $request->query('to') ? (string) $request->query('to') : null;

        $report = $this->analytics->buildReport($preset, $from, $to);

        return view('admin.analytics', [
            'report' => $report,
            'from' => $from,
            'to' => $to,
        ]);
    }

    public function exportAnalyticsCsv(Request $request): StreamedResponse
    {
        $preset = (string) $request->query('range', '7d');
        $from = $request->query('from') ? (string) $request->query('from') : null;
        $to = $request->query('to') ? (string) $request->query('to') : null;
        $report = $this->analytics->buildReport($preset, $from, $to);

        $this->audit->log(
            'analytics.export_csv',
            'analytics',
            0,
            ['range' => $report['range']['preset']],
            null,
            $request->user()?->id,
            'admin'
        );

        return response()->streamDownload(function () use ($report): void {
            $out = fopen('php://output', 'w');
            if ($out === false) {
                return;
            }
            fputcsv($out, ['Metric', 'Value', 'Notes']);
            fputcsv($out, ['Reporting range', $report['range']['label'], $report['timezone']]);
            fputcsv($out, ['Incomplete period', $report['range']['is_incomplete'] ? 'Yes' : 'No', '']);
            foreach ($report['metrics'] as $key => $value) {
                fputcsv($out, [$key, $value === null ? 'unavailable' : (string) $value, str_contains($key, '_est') ? 'estimated' : 'measured']);
            }
            fclose($out);
        }, 'lakbaylink-analytics-'.$report['range']['preset'].'.csv', [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    public function resources(): View
    {
        $overview = $this->resources->collectOverview();
        $lastRun = DB::table('audit_logs')->where('entity_type', 'maintenance')
            ->where('actor_role', 'system')->where('action', 'like', 'maintenance.snapshot-resources.%')
            ->latest('id')->first(['action', 'created_at']);
        $lastSuccess = DB::table('audit_logs')->where('entity_type', 'maintenance')
            ->where('actor_role', 'system')->where('action', 'maintenance.snapshot-resources.completed')->max('created_at');
        $storage = collect($overview['metrics'])->first(fn (array $metric): bool => $metric['service_key'] === 'neon_postgres' && $metric['unit'] === 'MB');
        $previous = DB::table('resource_usage_snapshots')->where('service_key', 'neon_postgres')
            ->where('metric_label', $storage['label'])->whereNotNull('used_value')
            ->where('captured_at', '<=', now()->subDay())->latest('captured_at')->first(['used_value', 'captured_at']);

        return view('admin.resources', [
            'overview' => $overview,
            'storage' => $storage,
            'previous' => $previous,
            'lastSuccess' => $lastSuccess ? Carbon::parse($lastSuccess) : null,
            'lastRun' => $lastRun,
            'overdue' => config('circles.enabled') ? DB::table('circle_locations')->where('expires_at', '<=', now()->subMinutes(90))->count() : null,
        ]);
    }

    public function captureSnapshot(Request $request): RedirectResponse
    {
        $count = $this->resources->recordSnapshot();
        $this->audit->log('resources.snapshot', 'resource_monitoring', 0, ['metrics_recorded' => $count], null, $request->user()?->id, 'admin');

        return back()->with('status', "Recorded {$count} resource usage snapshot metric(s).");
    }

    public function updateQuotaConfig(Request $request, string $serviceKey): RedirectResponse
    {
        $validated = $request->validate([
            'plan_name' => ['required', 'string', 'max:80'],
            'monthly_allowance' => ['nullable', 'numeric', 'min:0'],
            'daily_allowance' => ['nullable', 'numeric', 'min:0'],
            'storage_allowance_mb' => ['nullable', 'numeric', 'min:0'],
            'monthly_cost_php' => ['required', 'numeric', 'min:0'],
            'warn_approaching_pct' => ['required', 'integer', 'min:1', 'max:99'],
            'warn_high_pct' => ['required', 'integer', 'min:2', 'max:100'],
            'warn_critical_pct' => ['required', 'integer', 'min:3', 'max:100'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $updated = DB::table('resource_quota_configs')
            ->where('service_key', $serviceKey)
            ->update([
                'plan_name' => $validated['plan_name'],
                'monthly_allowance' => $validated['monthly_allowance'] ?? null,
                'daily_allowance' => $validated['daily_allowance'] ?? null,
                'storage_allowance_mb' => $validated['storage_allowance_mb'] ?? null,
                'monthly_cost_centavos' => (int) round(((float) $validated['monthly_cost_php']) * 100),
                'warn_approaching_pct' => $validated['warn_approaching_pct'],
                'warn_high_pct' => $validated['warn_high_pct'],
                'warn_critical_pct' => $validated['warn_critical_pct'],
                'notes' => $validated['notes'] ?? null,
                'verified_at' => now(),
                'updated_at' => now(),
            ]);

        abort_unless($updated > 0, 404);

        $this->audit->log('resources.config_updated', 'resource_quota_config', 0, [
            'service_key' => $serviceKey,
            'plan_name' => $validated['plan_name'],
            'monthly_cost_php' => $validated['monthly_cost_php'],
        ], null, $request->user()?->id, 'admin');

        return back()->with('status', "Updated free-tier quota settings for {$serviceKey}.");
    }
}
