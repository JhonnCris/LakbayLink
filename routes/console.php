<?php

use App\Domains\Administration\ResourceMonitoringService;
use App\Domains\Administration\SourceCollectionService;
use App\Domains\Administration\VisitorAnalyticsService;
use App\Models\User;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schedule;
use Illuminate\Support\Str;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('lakbay:collect-sources', function (SourceCollectionService $collector) {
    $sources = DB::table('information_sources')->where('is_active', true)->whereNotNull('base_url')->where('base_url', '!=', '')->get();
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

    $user = User::updateOrCreate(
        ['email' => $email],
        ['name' => $name, 'password' => Hash::make($password), 'email_verified_at' => now()]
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

Artisan::command('lakbay:prune-analytics {--days=90}', function (VisitorAnalyticsService $analytics) {
    $days = (int) $this->option('days');
    $result = $analytics->pruneExpired($days);
    $this->info("Pruned {$result['events_deleted']} event(s) and {$result['sessions_deleted']} session(s) older than {$days} days.");

    return 0;
})->purpose('Delete expired raw analytics records per privacy retention policy');

Artisan::command('lakbay:snapshot-resources', function (ResourceMonitoringService $resources) {
    $count = $resources->recordSnapshot();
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
    $isLocalDb = $driver === 'sqlite' || (in_array($host, ['127.0.0.1', 'localhost', ''], true) && ! str_contains($url, 'neon.tech'));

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

    $user = User::updateOrCreate(
        ['email' => $email],
        ['name' => $name, 'password' => Hash::make($password), 'email_verified_at' => now()]
    );

    $roleId = DB::table('roles')->where('name', 'traveler')->value('id');
    if ($roleId) {
        DB::table('role_user')->insertOrIgnore([
            'role_id' => $roleId,
            'user_id' => $user->id,
            'assigned_at' => now(),
        ]);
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
