<?php

use App\Domains\Administration\AccountProvisioner;
use App\Domains\Administration\ResourceMonitoringService;
use App\Domains\Administration\SourceCollectionService;
use App\Domains\Administration\VisitorAnalyticsService;
use Illuminate\Database\Query\Builder;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schedule;
use Illuminate\Support\Str;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('lakbay:collect-sources {--resume-today} {--existing-only}', function (SourceCollectionService $collector) {
    $existingOnly = (bool) $this->option('existing-only');
    $sources = DB::table('information_sources')->where('is_active', true)->whereNotNull('base_url')->where('base_url', '!=', '')
        ->when($existingOnly, fn ($query) => $query->where('source_type', 'official_website'))->get();
    if ($sources->isEmpty()) {
        $this->info('No active information sources registered.');

        return 0;
    }

    $failed = false;
    foreach ($sources as $source) {
        if ($this->option('resume-today') && DB::table('source_collection_jobs')
            ->select('id')
            ->where('information_source_id', $source->id)
            ->where('status', 'completed')
            ->where('started_at', '>=', now('UTC')->startOfDay())
            ->where('started_at', '>=', $source->updated_at ?? now('UTC')->startOfDay())
            ->exists()) {
            continue;
        }

        $result = $collector->collect((int) $source->id, existingOnly: $existingOnly);
        $failed = $failed || $result['status'] !== 'completed';
        $this->line("[{$result['status']}] source #{$source->id} — discovered: {$result['discovered']}, extracted: {$result['extracted']}, updates: {$result['proposed_updates']}");
    }

    return $failed ? 1 : 0;
})->purpose('Collect and stage tourism information from registered public sources');

Artisan::command('lakbay:check-stale', function () {
    $cutoff = now()->subDays(max(1, (int) config('lakbay.stale_evidence_days', 90)));
    $staleCount = DB::table('destinations')
        ->where('publication_status', 'published')
        ->where('verification_status', 'verified')
        ->where(function ($q) use ($cutoff) {
            $q->whereNull('last_verified_at')->orWhere('last_verified_at', '<', $cutoff);
        })
        ->update(['verification_status' => 'stale', 'updated_at' => now()]);

    $this->info("Flagged {$staleCount} destination(s) as stale for re-verification.");

    return 0;
})->purpose('Flag published destinations older than 90 days for re-verification');

Artisan::command('lakbay:create-admin {email} {name=LakbayLink Owner}', function () {
    $email = (string) $this->argument('email');
    $name = (string) $this->argument('name');
    $password = (string) $this->secret('Enter a strong administrator password (min 12 chars)');

    if (strlen($password) < 12) {
        $this->error('Password must be at least 12 characters.');

        return 1;
    }

    if (! app(AccountProvisioner::class)->create($email, $name, $password, 'admin')) {
        $this->error('Check the name, email and seeded role. Existing accounts cannot be overwritten.');

        return 1;
    }

    $this->info("Administrator account provisioned for {$email}. Enroll TOTP MFA under /admin/security.");

    return 0;
})->purpose('Securely provision an administrator account (no hardcoded defaults)');

Artisan::command('lakbay:prune-analytics {--days=90}', function (VisitorAnalyticsService $analytics) {
    $days = (int) $this->option('days');
    $result = $analytics->pruneExpired($days);
    $this->info("Pruned {$result['events_deleted']} event(s) and {$result['sessions_deleted']} session(s) older than {$days} days.");

    return 0;
})->purpose('Delete expired raw analytics records per privacy retention policy');

Artisan::command('lakbay:snapshot-resources {--external : Exclude runner-local file measurements}', function (ResourceMonitoringService $resources) {
    $count = $resources->recordSnapshot((bool) $this->option('external'));
    $this->info("Captured {$count} resource monitoring snapshot metric(s).");

    return 0;
})->purpose('Record free-tier resource usage snapshot');

Artisan::command('lakbay:create-local-traveler {email=traveler@lakbaylink.test} {name=Local Traveler}', function () {
    if (! app()->environment('local', 'testing')) {
        $this->error('Refusing to create a local test account outside local/testing environment.');

        return 1;
    }

    $driver = config('database.default');
    $host = (string) config("database.connections.{$driver}.host", '');
    $url = (string) config("database.connections.{$driver}.url", '');
    $localHosts = ['127.0.0.1', 'localhost', '::1', '[::1]'];
    $isLocalDb = $url !== ''
        ? in_array(parse_url($url, PHP_URL_HOST), $localHosts, true)
        : ($driver === 'sqlite' || in_array($host, $localHosts, true));

    if (! $isLocalDb) {
        $this->error('Refusing to provision local test account on a non-local database host.');

        return 1;
    }

    $email = (string) $this->argument('email');
    $name = (string) $this->argument('name');
    $password = (string) $this->secret('Enter password for local traveler (leave blank to generate a random local password)');
    $generated = false;

    if ($password === '') {
        $password = Str::password(14, true, true, false);
        $generated = true;
    } elseif (strlen($password) < 8) {
        $this->error('Password must be at least 8 characters.');

        return 1;
    }

    if (! app(AccountProvisioner::class)->create($email, $name, $password, 'traveler')) {
        $this->error('Check the name, email and seeded role. Existing accounts cannot be overwritten.');

        return 1;
    }

    $this->info("Verified local traveler provisioned: {$email}");
    if ($generated) {
        $this->line("Generated local-only password (save this now, not stored in source): {$password}");
    }

    return 0;
})->purpose('Provision a verified local-only tourist account for development testing');

Schedule::command('lakbay:collect-sources')->weekly()->withoutOverlapping();
Schedule::command('lakbay:check-stale')->daily()->withoutOverlapping();
Schedule::command('lakbay:prune-analytics')->daily()->withoutOverlapping();
Schedule::command('lakbay:snapshot-resources')->daily()->withoutOverlapping();

// Delete abandoned proof without touching published destinations.
Artisan::command('lakbay:expire-business-evidence', function () {
    $count = DB::table('business_requests')->whereIn('status', ['pending', 'disputed'])->where('created_at', '<', now()->subDays(30))
        ->update(['status' => 'expired', 'proof' => null, 'photo' => null, 'pending_key' => null, 'updated_at' => now()]);
    $this->info("Expired {$count} business submissions.");
})->purpose('Purge abandoned ownership evidence after 30 days');
Schedule::command('lakbay:expire-business-evidence')->daily()->withoutOverlapping();

Artisan::command('lakbay:prune-audit', function (): void {
    $cutoff = now()->subMonthsNoOverflow(12);
    DB::transaction(function () use ($cutoff): void {
        $latestDecisions = DB::table('audit_logs')
            ->whereIn('action', ['photography.approve', 'photography.reject'])
            ->groupBy('entity_type')->selectRaw('max(id)');

        DB::table('audit_logs')->where('created_at', '<=', $cutoff)
            ->whereNotIn('id', $latestDecisions)->delete();

        // The photo review screen uses the latest decision ID for optimistic locking.
        DB::table('audit_logs')->where('created_at', '<=', $cutoff)
            ->whereIn('id', $latestDecisions)
            ->where(function (Builder $query): void {
                $query->whereNotNull('changes')->orWhereNotNull('actor_id')->orWhereNotNull('actor_role')
                    ->orWhereNotNull('ip_address')->orWhereNotNull('user_agent');
            })
            ->update(['actor_id' => null, 'actor_role' => null, 'ip_address' => null, 'user_agent' => null, 'changes' => null]);
    });
})->purpose('Expire audit details after 12 months while preserving photo review decisions');
Schedule::command('lakbay:prune-audit')->daily()->withoutOverlapping();

Artisan::command('lakbay:expire-complaints', function (): void {
    DB::table('private_complaints')->where('created_at', '<=', now()->subDays(90))->delete();
})->purpose('Delete private complaints after 90 days');
Schedule::command('lakbay:expire-complaints')->daily()->withoutOverlapping();

Artisan::command('lakbay:expire-circles', function (): void {
    DB::table('circle_locations')->where('expires_at', '<=', now())->delete();
    DB::table('circle_invites')->where('expires_at', '<=', now())->delete();
    DB::table('circle_notices')->where('created_at', '<', now()->subDays(30))->delete();
})->purpose('Remove expired sharing sessions and invitations');
Schedule::command('lakbay:expire-circles')->everyMinute();
