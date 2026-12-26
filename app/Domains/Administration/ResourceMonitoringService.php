<?php

namespace App\Domains\Administration;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;

/**
 * Free-tier resource usage monitoring for LakbayLink's ₱0/month target stack:
 * - Render Web Service
 * - Neon PostgreSQL (or local PostgreSQL / SQLite during dev)
 * - Mailjet Transactional Email
 * - GitHub CI / Repository
 * - LakbayLink Application internals
 *
 * Clearly distinguishes `live_provider`, `direct_measured`, `app_tracked`,
 * `estimated`, `manual`, and `unavailable` metrics. Never fabricates usage.
 */
class ResourceMonitoringService
{
    public function seedDefaultConfigs(): void
    {
        $defaults = [
            [
                'service_key' => 'render',
                'service_name' => 'Render Web Service',
                'plan_name' => 'Free Tier (provisional)',
                'monthly_cost_centavos' => 0,
                'currency' => 'PHP',
                'monthly_allowance' => 750,
                'daily_allowance' => null,
                'storage_allowance_mb' => 512,
                'measurement_unit' => 'instance_hours',
                'reset_period' => 'monthly',
                'official_url' => 'https://dashboard.render.com',
                'notes' => '512 MB RAM, sleeps after 15 min idle, ephemeral disk, no free workers/cron.',
            ],
            [
                'service_key' => 'neon_postgres',
                'service_name' => 'Neon PostgreSQL',
                'plan_name' => 'Free Plan (verified Dec 2026)',
                'monthly_cost_centavos' => 0,
                'currency' => 'PHP',
                'monthly_allowance' => 100,
                'daily_allowance' => null,
                'storage_allowance_mb' => 1024,
                'measurement_unit' => 'cu_hours',
                'reset_period' => 'monthly',
                'official_url' => 'https://console.neon.tech/app/projects/gentle-scene-12341909',
                'notes' => '1 GB storage cap, 100 CU-hours/mo, 5 GB/mo public egress, scales to zero after 5 min idle. No artificial keep-alive traffic.',
            ],
            [
                'service_key' => 'mailjet',
                'service_name' => 'Mailjet Transactional Email',
                'plan_name' => 'Free Tier (provisional)',
                'monthly_cost_centavos' => 0,
                'currency' => 'PHP',
                'monthly_allowance' => 6000,
                'daily_allowance' => 200,
                'storage_allowance_mb' => null,
                'measurement_unit' => 'emails',
                'reset_period' => 'monthly_and_daily',
                'official_url' => 'https://app.mailjet.com',
                'notes' => '6,000 emails/month, 200 emails/day cap. Separate LakbayLink sender identity.',
            ],
            [
                'service_key' => 'github',
                'service_name' => 'GitHub Repository & CI',
                'plan_name' => 'Free Tier (provisional)',
                'monthly_cost_centavos' => 0,
                'currency' => 'PHP',
                'monthly_allowance' => 2000,
                'daily_allowance' => null,
                'storage_allowance_mb' => 500,
                'measurement_unit' => 'actions_minutes',
                'reset_period' => 'monthly',
                'official_url' => 'https://github.com/JhonnCris/LakbayLink/actions',
                'notes' => 'Free Actions minutes for private repos; public repos receive unlimited standard runners.',
            ],
            [
                'service_key' => 'app_storage',
                'service_name' => 'LakbayLink Application',
                'plan_name' => 'Local / Container Internal',
                'monthly_cost_centavos' => 0,
                'currency' => 'PHP',
                'monthly_allowance' => null,
                'daily_allowance' => null,
                'storage_allowance_mb' => 512,
                'measurement_unit' => 'MB',
                'reset_period' => 'continuous',
                'official_url' => null,
                'notes' => 'Logs, cache, collection jobs, pending review queue, and stale record counts.',
            ],
        ];

        foreach ($defaults as $row) {
            DB::table('resource_quota_configs')->insertOrIgnore(array_merge($row, [
                'warn_approaching_pct' => 70,
                'warn_high_pct' => 85,
                'warn_critical_pct' => 95,
                'created_at' => now(),
                'updated_at' => now(),
            ]));
        }
    }

    public function classifyWarning(?float $utilizationPct, int $approaching = 70, int $high = 85, int $critical = 95): string
    {
        if ($utilizationPct === null) {
            return 'unavailable';
        }

        return match (true) {
            $utilizationPct >= 100.0 => 'limit_reached',
            $utilizationPct >= $critical => 'critical',
            $utilizationPct >= $high => 'high',
            $utilizationPct >= $approaching => 'approaching',
            default => 'normal',
        };
    }

    /**
     * Collect a fresh snapshot of directly measured and application-tracked metrics.
     *
     * @return array<string, mixed>
     */
    public function collectOverview(): array
    {
        $this->seedDefaultConfigs();
        $configs = DB::table('resource_quota_configs')->get()->keyBy('service_key');

        // 1. Database storage (direct PostgreSQL measurement or SQLite file size)
        $driver = DB::getDriverName();
        $dbSizeMb = null;
        $largestTables = [];
        $activeConnections = null;

        if ($driver === 'pgsql') {
            $sizeRow = DB::selectOne('SELECT pg_database_size(current_database()) AS bytes');
            $dbSizeMb = $sizeRow ? round(((float) $sizeRow->bytes) / 1048576, 2) : null;
            $largestTables = DB::select(
                'SELECT relname AS table_name, round(pg_total_relation_size(relid) / 1048576.0, 3) AS size_mb
                 FROM pg_catalog.pg_statio_user_tables
                 ORDER BY pg_total_relation_size(relid) DESC LIMIT 8'
            );
            $connRow = DB::selectOne('SELECT count(*) AS cnt FROM pg_stat_activity WHERE datname = current_database()');
            $activeConnections = $connRow ? (int) $connRow->cnt : null;
        } elseif ($driver === 'sqlite') {
            $dbPath = (string) config('database.connections.sqlite.database');
            if ($dbPath !== ':memory:' && is_file($dbPath)) {
                $dbSizeMb = round(filesize($dbPath) / 1048576, 2);
            }
        }

        $pgCfg = $configs->get('neon_postgres');
        $pgAllowance = $pgCfg?->storage_allowance_mb ? (float) $pgCfg->storage_allowance_mb : 1024.0;
        $pgUtil = $dbSizeMb !== null && $pgAllowance > 0 ? round(($dbSizeMb / $pgAllowance) * 100, 2) : null;

        // 2. Mailjet app-tracked email counts (distinguished from provider account-wide usage)
        $emailsToday = DB::table('analytics_events')
            ->where('event_type', 'email_sent')
            ->where('occurred_at', '>=', now()->startOfDay())
            ->count();
        $emailsMonth = DB::table('analytics_events')
            ->where('event_type', 'email_sent')
            ->where('occurred_at', '>=', now()->startOfMonth())
            ->count();
        $emailsFailed = DB::table('analytics_events')
            ->where('event_type', 'email_failed')
            ->where('occurred_at', '>=', now()->startOfMonth())
            ->count();

        $mjCfg = $configs->get('mailjet');
        $mjDailyUtil = $mjCfg?->daily_allowance ? round(($emailsToday / (float) $mjCfg->daily_allowance) * 100, 2) : null;
        $mjMonthUtil = $mjCfg?->monthly_allowance ? round(($emailsMonth / (float) $mjCfg->monthly_allowance) * 100, 2) : null;

        // 3. Application storage / logs / collection jobs
        $logsBytes = 0;
        $logPath = storage_path('logs');
        if (File::isDirectory($logPath)) {
            foreach (File::files($logPath) as $f) {
                $logsBytes += $f->getSize();
            }
        }
        $logsMb = round($logsBytes / 1048576, 2);

        $jobsTotal = DB::table('source_collection_jobs')->count();
        $jobsFailed = DB::table('source_collection_jobs')->where('status', 'failed')->count();
        $lastSuccessJob = DB::table('source_collection_jobs')
            ->where('status', 'completed')
            ->orderByDesc('finished_at')
            ->value('finished_at');
        $pendingQueue = DB::table('destinations')
            ->whereIn('publication_status', ['draft', 'pending_review'])
            ->count();
        $staleCount = DB::table('destinations')
            ->where('publication_status', 'published')
            ->where('verification_status', 'stale')
            ->count();
        $analyticsEventsCount = DB::table('analytics_events')->count();

        $metrics = [
            [
                'service_key' => 'neon_postgres',
                'label' => 'Database storage ('.strtoupper($driver).')',
                'used' => $dbSizeMb,
                'allowance' => $pgAllowance,
                'unit' => 'MB',
                'utilization_pct' => $pgUtil,
                'measurement_type' => $dbSizeMb !== null ? 'direct_measured' : 'unavailable',
                'source' => $driver === 'pgsql' ? 'pg_database_size()' : 'SQLite file size',
                'warning_level' => $this->classifyWarning($pgUtil, (int) ($pgCfg->warn_approaching_pct ?? 70), (int) ($pgCfg->warn_high_pct ?? 85), (int) ($pgCfg->warn_critical_pct ?? 95)),
                'recommendation' => $pgUtil !== null && $pgUtil >= 70 ? 'Review analytics retention and prune expired raw events.' : null,
            ],
            [
                'service_key' => 'neon_postgres',
                'label' => 'Neon compute allowance',
                'used' => null,
                'allowance' => $pgCfg?->monthly_allowance ? (float) $pgCfg->monthly_allowance : 100,
                'unit' => 'CU-hrs',
                'utilization_pct' => null,
                'measurement_type' => 'unavailable',
                'source' => 'Neon API key not configured — verify in Neon Console',
                'warning_level' => 'unavailable',
                'recommendation' => 'Free plan suspends compute after 5 min idle to conserve the 100 CU-hr/mo budget.',
            ],
            [
                'service_key' => 'neon_postgres',
                'label' => 'Neon public network egress',
                'used' => null,
                'allowance' => 5120,
                'unit' => 'MB',
                'utilization_pct' => null,
                'measurement_type' => 'unavailable',
                'source' => 'Neon API key not configured — verify in Neon Console',
                'warning_level' => 'unavailable',
                'recommendation' => 'Free plan includes 5 GB/mo public network transfer per project.',
            ],
            [
                'service_key' => 'mailjet',
                'label' => 'Emails submitted (this month)',
                'used' => $emailsMonth,
                'allowance' => $mjCfg?->monthly_allowance ? (float) $mjCfg->monthly_allowance : 6000,
                'unit' => 'emails',
                'utilization_pct' => $mjMonthUtil,
                'measurement_type' => 'app_tracked',
                'source' => 'LakbayLink submissions only. Account usage and remaining shared quota unavailable.',
                'warning_level' => $this->classifyWarning($mjMonthUtil, (int) ($mjCfg->warn_approaching_pct ?? 70), (int) ($mjCfg->warn_high_pct ?? 85), (int) ($mjCfg->warn_critical_pct ?? 95)),
                'recommendation' => $mjMonthUtil !== null && $mjMonthUtil >= 70 ? 'Review email verification resend rate and rate limits.' : null,
            ],
            [
                'service_key' => 'mailjet',
                'label' => 'Emails submitted (today)',
                'used' => $emailsToday,
                'allowance' => $mjCfg?->daily_allowance ? (float) $mjCfg->daily_allowance : 200,
                'unit' => 'emails',
                'utilization_pct' => $mjDailyUtil,
                'measurement_type' => 'app_tracked',
                'source' => 'LakbayLink submissions only. IskoLink may share this daily cap.',
                'warning_level' => $this->classifyWarning($mjDailyUtil, (int) ($mjCfg->warn_approaching_pct ?? 70), (int) ($mjCfg->warn_high_pct ?? 85), (int) ($mjCfg->warn_critical_pct ?? 95)),
                'recommendation' => $mjDailyUtil !== null && $mjDailyUtil >= 70 ? 'Monitor daily cap (200/day).' : null,
            ],
            [
                'service_key' => 'render',
                'label' => 'Render billable instance hours',
                'used' => null,
                'allowance' => $configs->get('render')?->monthly_allowance ? (float) $configs->get('render')->monthly_allowance : 750,
                'unit' => 'hours',
                'utilization_pct' => null,
                'measurement_type' => 'unavailable',
                'source' => 'Provider API token not configured — verify in Render Dashboard',
                'warning_level' => 'unavailable',
                'recommendation' => 'Check Render Dashboard manually; free tier provides 750 hrs/mo and sleeps after 15 min idle.',
            ],
            [
                'service_key' => 'github',
                'label' => 'GitHub Actions usage',
                'used' => null,
                'allowance' => $configs->get('github')?->monthly_allowance ? (float) $configs->get('github')->monthly_allowance : 2000,
                'unit' => 'minutes',
                'utilization_pct' => null,
                'measurement_type' => 'unavailable',
                'source' => 'GitHub billing API token not configured — check Actions tab',
                'warning_level' => 'unavailable',
                'recommendation' => 'Verify CI usage and artifact retention under repository Settings.',
            ],
            [
                'service_key' => 'app_storage',
                'label' => 'Application log files',
                'used' => $logsMb,
                'allowance' => 50,
                'unit' => 'MB',
                'utilization_pct' => round(($logsMb / 50) * 100, 2),
                'measurement_type' => 'direct_measured',
                'source' => 'storage/logs directory scan',
                'warning_level' => $this->classifyWarning(round(($logsMb / 50) * 100, 2)),
                'recommendation' => $logsMb >= 35 ? 'Rotate or archive old Laravel log files.' : null,
            ],
        ];

        $warnings = array_values(array_filter(
            $metrics,
            fn (array $m) => in_array($m['warning_level'], ['approaching', 'high', 'critical', 'limit_reached'], true)
        ));

        $totalMonthlyCostCentavos = (int) $configs->sum('monthly_cost_centavos');

        return [
            'configs' => $configs->values(),
            'metrics' => $metrics,
            'warnings' => $warnings,
            'database' => [
                'driver' => $driver,
                'size_mb' => $dbSizeMb,
                'connections' => $activeConnections,
                'largest_tables' => $largestTables,
                'analytics_events_count' => $analyticsEventsCount,
            ],
            'email' => [
                'today' => $emailsToday,
                'month' => $emailsMonth,
                'failed_month' => $emailsFailed,
            ],
            'app' => [
                'logs_mb' => $logsMb,
                'jobs_total' => $jobsTotal,
                'jobs_failed' => $jobsFailed,
                'last_success_job' => $lastSuccessJob,
                'pending_queue' => $pendingQueue,
                'stale_destinations' => $staleCount,
            ],
            'cost' => [
                'configured_monthly_php' => round($totalMonthlyCostCentavos / 100, 2),
                'currency' => 'PHP',
                'verified_actual' => null, // unavailable without provider billing APIs
            ],
            'captured_at' => now()->toIso8601String(),
        ];
    }

    public function recordSnapshot(bool $external = false): int
    {
        $overview = $this->collectOverview();
        $now = now();
        $inserted = 0;

        foreach ($overview['metrics'] as $m) {
            if ($external && $m['service_key'] === 'app_storage') {
                continue;
            }
            DB::table('resource_usage_snapshots')->insert([
                'service_key' => $m['service_key'],
                'metric_key' => md5($m['service_key'].':'.$m['label']),
                'metric_label' => $m['label'],
                'used_value' => $m['used'],
                'allowance_value' => $m['allowance'],
                'unit' => $m['unit'],
                'utilization_pct' => $m['utilization_pct'],
                'measurement_type' => $m['measurement_type'],
                'source_label' => $m['source'],
                'warning_level' => $m['warning_level'],
                'recommendation' => $m['recommendation'],
                'captured_at' => $now,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
            $inserted++;
        }

        return $inserted;
    }
}
