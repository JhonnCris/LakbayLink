<?php

use App\Domains\Administration\SourceCollectionService;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('lakbay:collect-sources', function (SourceCollectionService $collector) {
    $sources = DB::table('information_sources')->where('is_active', true)->get();
    if ($sources->isEmpty()) {
        $this->info('No active information sources registered.');
        return 0;
    }

    foreach ($sources as $source) {
        $result = $collector->collect((int) $source->id);
        $this->line("[{$result['status']}] {$source->name} — discovered: {$result['discovered']}, extracted: {$result['extracted']}, updates: {$result['proposed_updates']}");
    }

    return 0;
})->purpose('Collect and stage tourism information from registered public sources');

Artisan::command('lakbay:check-stale', function () {
    $cutoff = now()->subDays(90);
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

    $user = \App\Models\User::updateOrCreate(
        ['email' => $email],
        ['name' => $name, 'password' => \Illuminate\Support\Facades\Hash::make($password), 'email_verified_at' => now()]
    );

    $adminRoleId = DB::table('roles')->where('name', 'admin')->value('id');
    if ($adminRoleId) {
        DB::table('role_user')->insertOrIgnore([
            'role_id' => $adminRoleId,
            'user_id' => $user->id,
            'assigned_at' => now(),
        ]);
    }

    $this->info("Administrator account provisioned for {$email}. Enroll TOTP MFA under /admin/security.");
    return 0;
})->purpose('Securely provision an administrator account (no hardcoded defaults)');

Artisan::command('lakbay:prune-analytics {--days=90}', function (\App\Domains\Administration\VisitorAnalyticsService $analytics) {
    $days = (int) $this->option('days');
    $result = $analytics->pruneExpired($days);
    $this->info("Pruned {$result['events_deleted']} event(s) and {$result['sessions_deleted']} session(s) older than {$days} days.");
    return 0;
})->purpose('Delete expired raw analytics records per privacy retention policy');

Artisan::command('lakbay:snapshot-resources', function (\App\Domains\Administration\ResourceMonitoringService $resources) {
    $count = $resources->recordSnapshot();
    $this->info("Captured {$count} resource monitoring snapshot metric(s).");
    return 0;
})->purpose('Record free-tier resource usage snapshot');

Schedule::command('lakbay:collect-sources')->weekly()->withoutOverlapping();
Schedule::command('lakbay:check-stale')->daily()->withoutOverlapping();
Schedule::command('lakbay:prune-analytics')->daily()->withoutOverlapping();
Schedule::command('lakbay:snapshot-resources')->daily()->withoutOverlapping();
