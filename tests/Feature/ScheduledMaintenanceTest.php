<?php

namespace Tests\Feature;

use Database\Seeders\DatabaseSeeder;
use Illuminate\Contracts\Cache\LockProvider;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ScheduledMaintenanceTest extends TestCase
{
    use RefreshDatabase;

    public function test_failure_retries_only_unfinished_tasks_and_never_publishes(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->travelTo(now('UTC')->next('Sunday')->startOfDay());
        DB::table('information_sources')->update(['is_active' => false]);
        $id = DB::table('information_sources')->insertGetId([
            'name' => 'Isolated fixture', 'source_type' => 'official_website',
            'base_url' => 'http://127.0.0.1/fixture', 'is_active' => true,
        ]);
        $published = DB::table('destinations')->where('publication_status', 'published')->count();
        $this->artisan('lakbay:maintenance')->assertSuccessful();
        $this->assertDatabaseCount('source_collection_jobs', 0);
        $completedId = DB::table('information_sources')->insertGetId([
            'name' => 'Completed fixture', 'source_type' => 'official_website',
            'base_url' => 'http://127.0.0.1/completed', 'is_active' => true,
        ]);
        DB::table('source_collection_jobs')->insert([
            'information_source_id' => $completedId, 'status' => 'completed',
            'started_at' => now(), 'finished_at' => now(),
        ]);
        $snapshots = DB::table('resource_usage_snapshots')->count();
        $this->assertGreaterThan(0, $snapshots);
        $this->assertDatabaseMissing('resource_usage_snapshots', ['service_key' => 'app_storage']);
        $this->artisan('lakbay:maintenance --include-collection')->expectsOutput('collect-sources failed')->assertFailed();
        DB::table('information_sources')->where('id', $id)->update(['is_active' => false]);
        $this->artisan('lakbay:maintenance --include-collection')->expectsOutput('collect-sources completed')->assertSuccessful();
        $this->artisan('lakbay:maintenance --include-collection')->expectsOutput('collect-sources already completed')->assertSuccessful();
        $this->assertDatabaseCount('resource_usage_snapshots', $snapshots);
        $this->assertSame($published, DB::table('destinations')->where('publication_status', 'published')->count());
        $this->travel(1)->day();
        $this->artisan('lakbay:maintenance --include-collection')->expectsOutput('snapshot-resources completed')->assertSuccessful();
        $this->assertSame(1, DB::table('source_collection_jobs')->where('information_source_id', $completedId)->count());
        $this->assertSame(1, DB::table('source_collection_jobs')->where('information_source_id', $id)->count());
        $this->assertDatabaseHas('audit_logs', ['action' => 'maintenance.collect-sources.failed']);
        $this->assertDatabaseHas('audit_logs', ['action' => 'maintenance.snapshot-resources.completed']);
    }

    public function test_overlap_fails_without_running_any_task(): void
    {
        $store = Cache::store('database')->getStore();
        $this->assertInstanceOf(LockProvider::class, $store);
        $lock = $store->lock('maintenance:running', 1800);
        $this->assertTrue($lock->get());
        $this->artisan('lakbay:maintenance')->assertFailed();
        $this->assertDatabaseCount('resource_usage_snapshots', 0);
        $lock->release();
    }
}
