<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class TravelCircleTest extends TestCase
{
    use RefreshDatabase;

    private function position(int $circle): array
    {
        return ['circle' => $circle, 'audience' => DB::table('circle_members')->where('circle_id', $circle)->max('id'), 'minutes' => 15, 'consent' => true, 'adult' => true, 'approximate' => true, 'latitude' => 7.12345, 'longitude' => 125.61234, 'sample' => now()->getTimestampMs(), 'accuracy' => 12];
    }

    public function test_circle_schema_can_roll_back_and_reapply_without_removing_users(): void
    {
        $user = User::factory()->create();
        $migration = require database_path('migrations/2026_12_27_030654_create_travel_circles.php');
        $migration->down();
        $this->assertFalse(DB::getSchemaBuilder()->hasTable('circle_locations'));
        $migration->up();
        $this->assertTrue(DB::getSchemaBuilder()->hasTable('circle_locations'));
        $this->assertDatabaseHas('users', ['id' => $user->id]);
    }

    public function test_private_invitation_and_revocable_consent(): void
    {
        [$owner,$member,$other] = User::factory()->count(3)->create();
        $this->actingAs($owner)->postJson('/circles/create', ['name' => 'Trip'])->assertOk();
        $circle = DB::table('circles')->value('id');
        $code = $this->postJson('/circles/invite', ['circle' => $circle, 'email' => $member->email])->assertOk()->json('code');
        $this->assertDatabaseMissing('circle_invites', ['digest' => $code]);
        $this->actingAs($other)->postJson('/circles/accept', compact('code'))->assertNotFound();
        $this->postJson('/circles/locations/start', $this->position($circle))->assertForbidden();
        $this->actingAs($member)->postJson('/circles/accept', compact('code'))->assertOk();
        $this->postJson('/circles/accept', compact('code'))->assertNotFound();
        $this->postJson('/circles/close', compact('circle'))->assertForbidden();
        $this->getJson('/circles/locations')->assertExactJson(['locations' => []]);
        $fix = $this->position($circle);
        $this->postJson('/circles/locations/start', ['latitude' => 91] + $fix)->assertUnprocessable();
        $this->postJson('/circles/locations/start', ['adult' => false] + $fix)->assertUnprocessable();
        $this->postJson('/circles/locations/start', ['consent' => false] + $fix)->assertUnprocessable();
        $key = $this->postJson('/circles/locations/start', $fix)->assertOk()->json('key');
        $this->postJson('/circles/locations/update', compact('key') + $fix)->assertConflict();
        $this->travel(12)->seconds();
        $this->postJson('/circles/locations/update', compact('key') + $this->position($circle))->assertOk();
        $this->assertDatabaseCount('circle_locations', 1);
        $this->actingAs($other)->getJson('/circles/locations')->assertJsonCount(0, 'locations');
        $this->actingAs($owner)->getJson('/circles/locations')->assertJsonPath('locations.0.lat', 7.12)->assertDontSee($key)->assertDontSee('7.12345');
        $this->postJson('/circles/block', ['target' => $member->id] + compact('circle'))->assertOk();
        $this->getJson('/circles/locations')->assertJsonCount(0, 'locations');
        $this->actingAs($member)->postJson('/circles/locations/stop', compact('circle'))->assertOk();
        $this->postJson('/circles/locations/update', compact('key') + $this->position($circle))->assertConflict();
        $this->assertDatabaseCount('circle_locations', 0);
    }

    public function test_limits_roles_invitation_expiry_and_removal(): void
    {
        [$owner,$other,$third] = User::factory()->count(3)->create();
        $this->actingAs($owner)->postJson('/circles/create', ['name' => 'Trip'])->assertOk();
        $circle = DB::table('circles')->value('id');
        $this->get('/circles')->assertOk()->assertSee('Trip');
        $invite = ['circle' => $circle, 'email' => $other->email];
        $code = $this->postJson('/circles/invite', $invite)->assertOk()->json('code');
        $this->postJson('/circles/revoke', ['circle' => $circle, 'invite' => DB::table('circle_invites')->value('id')])->assertOk();
        $this->actingAs($other)->postJson('/circles/accept', compact('code'))->assertNotFound();
        $code = $this->actingAs($owner)->postJson('/circles/invite', $invite)->json('code');
        $this->travel(25)->hours();
        $this->actingAs($other)->postJson('/circles/accept', compact('code'))->assertNotFound();
        $code = $this->actingAs($owner)->postJson('/circles/invite', $invite)->json('code');
        $this->actingAs($other)->postJson('/circles/accept', compact('code'))->assertOk();
        config(['circles.members' => 2, 'circles.circles' => 1]);
        $this->postJson('/circles/create', ['name' => 'Another'])->assertConflict();
        $this->postJson('/circles/transfer', ['circle' => $circle, 'target' => $other->id])->assertForbidden();
        $code = $this->actingAs($owner)->postJson('/circles/invite', ['circle' => $circle, 'email' => $third->email])->json('code');
        $this->actingAs($third)->postJson('/circles/accept', compact('code'))->assertConflict();
        $this->actingAs($owner)->postJson('/circles/locations/start', $this->position($circle))->assertOk();
        $this->postJson('/circles/transfer', ['circle' => $circle, 'target' => $other->id])->assertOk();
        $this->assertDatabaseCount('circle_invites', 0);
        $this->actingAs($other)->postJson('/circles/remove', ['circle' => $circle, 'target' => $owner->id])->assertOk();
        $this->assertDatabaseCount('circle_locations', 0);
        $this->actingAs($owner)->postJson('/circles/locations/start', $this->position($circle))->assertForbidden();
        $this->actingAs($other)->postJson('/circles/close', compact('circle'))->assertOk();
        $this->assertDatabaseCount('circle_members', 0);
    }

    public function test_restart_invalidates_previous_device_and_logout_clears_all(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user)->postJson('/circles/create', ['name' => 'Group'])->assertOk();
        $circle = DB::table('circles')->value('id');
        $key = $this->postJson('/circles/locations/start', $this->position($circle))->json('key');
        $this->postJson('/circles/locations/start', ['approximate' => false] + $this->position($circle))->assertOk();
        $this->postJson('/circles/locations/update', compact('key') + $this->position($circle))->assertForbidden();
        $this->postJson('/circles/locations/extend', ['minutes' => 30, 'consent' => true, 'circle' => $circle])->assertUnprocessable();
        $this->postJson('/circles/locations/extend', ['minutes' => 30, 'consent' => true, 'adult' => true, 'circle' => $circle])->assertOk();
        $this->travel(1)->minutes();
        $this->postJson('/circles/locations/extend', ['minutes' => 1440, 'consent' => true, 'adult' => true, 'circle' => $circle])->assertUnprocessable();
        $this->postJson('/circles/locations/stop-all')->assertOk();
        $this->assertDatabaseCount('circle_locations', 0);
        $this->postJson('/circles/locations/start', $this->position($circle))->assertOk();
        $this->post('/logout')->assertRedirect();
        $this->assertDatabaseCount('circle_locations', 0);
    }

    public function test_new_and_returning_members_require_fresh_consent(): void
    {
        [$owner,$member] = User::factory()->count(2)->create();
        $this->actingAs($owner)->postJson('/circles/create', ['name' => 'Trip'])->assertOk();
        $circle = DB::table('circles')->value('id');
        $first = $this->position($circle);
        $this->postJson('/circles/locations/start', $first)->assertOk();
        foreach ([1, 2] as $attempt) {
            $code = $this->actingAs($owner)->postJson('/circles/invite', ['circle' => $circle, 'email' => $member->email])->json('code');
            $this->actingAs($member)->postJson('/circles/accept', compact('code'))->assertOk();
            $this->getJson('/circles/locations')->assertJsonCount(0, 'locations');
            $this->actingAs($owner)->postJson('/circles/locations/start', $first)->assertConflict();
            $this->postJson('/circles/locations/start', $this->position($circle))->assertOk();
            $this->actingAs($member)->getJson('/circles/locations')->assertJsonCount(1, 'locations');
            $this->postJson('/circles/leave', compact('circle'))->assertOk();
        }
    }

    public function test_location_query_is_bounded_at_group_capacity(): void
    {
        $people = User::factory()->count(20)->create();
        $owner = $people->first();
        $this->actingAs($owner)->postJson('/circles/create', ['name' => 'Performance'])->assertOk();
        $circle = DB::table('circles')->value('id');
        $keys = [];
        foreach ([2, 5, 10, 20] as $size) {
            foreach ($people->take($size)->skip(max(1, count($keys))) as $person) {
                DB::table('circle_members')->insert(['circle_id' => $circle, 'user_id' => $person->id]);
            }
            foreach ($people->take($size) as $person) {
                $keys[$person->id] = $this->actingAs($person)->postJson('/circles/locations/start', $this->position($circle))->assertOk()->json('key');
            }
            $this->travel(12)->seconds();
            $writes = $reads = [];
            foreach ($people->take($size) as $person) {
                $fix = $this->position($circle) + ['key' => $keys[$person->id]];
                $this->actingAs($person);
                $start = hrtime(true);
                $this->postJson('/circles/locations/update', $fix)->assertOk();
                $writes[] = (hrtime(true) - $start) / 1e6;
                DB::flushQueryLog();
                DB::enableQueryLog();
                $start = hrtime(true);
                $this->getJson('/circles/locations')->assertJsonCount($size, 'locations');
                $reads[] = (hrtime(true) - $start) / 1e6;
                DB::disableQueryLog();
                $queries = collect(DB::getQueryLog())->filter(fn (array $q): bool => str_contains($q['query'], 'circle_locations'));
                $this->assertCount(1, $queries);
            }
            $this->assertDatabaseCount('circle_locations', $size);
            if (getenv('CIRCLE_METRICS')) {
                fwrite(STDERR, sprintf("members %d mean ms update %.2f read %.2f\n", $size, array_sum($writes) / $size, array_sum($reads) / $size));
                if ($size === 20 && DB::getDriverName() === 'pgsql') {
                    $query = $queries->first();
                    foreach (DB::select('EXPLAIN ANALYZE '.$query['query'], $query['bindings']) as $line) {
                        fwrite(STDERR, $line->{'QUERY PLAN'}."\n");
                    }
                }
            }
        }
    }

    public function test_location_access_throttling_and_admin_isolation(): void
    {
        $this->getJson('/circles/locations')->assertUnauthorized();
        $this->actingAs(User::factory()->unverified()->create())->postJson('/circles/create', ['name' => 'Private'])->assertForbidden();
        $this->seed(DatabaseSeeder::class);
        $admin = User::factory()->create(['mfa_enabled' => true]);
        DB::table('role_user')->insert(['user_id' => $admin->id, 'role_id' => DB::table('roles')->where('name', 'admin')->value('id'), 'assigned_at' => now()]);
        $owner = User::factory()->create();
        $this->actingAs($owner)->postJson('/circles/create', ['name' => 'Private'])->assertOk();
        $circle = DB::table('circles')->where('owner_id', $owner->id)->value('id');
        $fix = $this->position($circle);
        foreach ([['latitude' => '7.12'], ['longitude' => -181], ['accuracy' => -1], ['sample' => 1], ['sample' => now()->getTimestampMs() + 30000], ['minutes' => 1441]] as $invalid) {
            $this->postJson('/circles/locations/start', $invalid + $fix)->assertUnprocessable();
        }
        $key = $this->postJson('/circles/locations/start', $fix)->assertOk()->json('key');
        $this->actingAs($admin)->withSession(['admin_mfa_verified' => true])->getJson('/circles/locations')->assertExactJson(['locations' => []]);
        $this->postJson('/circles/locations/update', ['key' => $key] + $fix)->assertForbidden();
        $this->get('/notifications')->assertDontSee('7.12345');
        $this->actingAs($owner);
        for ($i = 0; $i < 30; $i++) {
            $response = $this->getJson('/circles/locations')->assertOk();
        }
        $this->assertStringContainsString('no-store', $response->headers->get('Cache-Control'));
        $this->getJson('/circles/locations')->assertTooManyRequests();
        for ($i = 7; $i < 180; $i++) {
            $this->postJson('/circles/locations/update', ['key' => $key] + $fix)->assertConflict();
        }
        $this->postJson('/circles/locations/update', ['key' => $key] + $fix)->assertTooManyRequests();
        $this->postJson('/circles/locations/stop', compact('circle'))->assertOk();
        $this->assertDatabaseCount('circle_locations', 0);
    }

    public function test_cleanup_deletes_only_expired_positions_without_viewer_traffic(): void
    {
        $owner = User::factory()->create();
        $this->actingAs($owner);
        foreach ([15, 30] as $minutes) {
            $this->postJson('/circles/create', ['name' => "Trip $minutes"])->assertOk();
            $circle = DB::table('circles')->where('owner_id', $owner->id)->where('name', "Trip $minutes")->value('id');
            $this->postJson('/circles/locations/start', ['minutes' => $minutes] + $this->position($circle))->assertOk();
        }

        $this->assertDatabaseCount('circle_locations', 2);
        $active = DB::table('circle_members')->where('circle_id', $circle)->value('id');
        $this->travel(16)->minutes();
        $this->assertDatabaseCount('circle_locations', 2);
        $this->artisan('lakbay:expire-circles')->assertSuccessful();
        $this->assertDatabaseCount('circle_locations', 1);
        $this->assertDatabaseHas('circle_locations', ['member_id' => $active]);
        $this->artisan('lakbay:expire-circles')->assertSuccessful();
        $this->assertDatabaseCount('circle_locations', 1);
        $this->travel(15)->minutes();
        $this->artisan('lakbay:expire-circles')->assertSuccessful();
        $this->assertDatabaseCount('circle_locations', 0);
        $this->assertDatabaseCount('circle_members', 2);
    }

    public function test_expiration_and_account_deletion(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user)->postJson('/circles/create', ['name' => 'Family'])->assertOk();
        $circle = DB::table('circles')->value('id');
        $this->postJson('/circles/locations/start', $this->position($circle))->assertOk();
        $this->travel(6)->minutes();
        $this->getJson('/circles/locations')->assertJsonMissingPath('locations.0.lat');
        $this->travel(10)->minutes();
        $this->getJson('/circles/locations')->assertJsonCount(0, 'locations');
        $this->postJson('/circles/locations/extend', ['circle' => $circle, 'minutes' => 30, 'consent' => true, 'adult' => true])->assertConflict();
        $this->artisan('lakbay:expire-circles')->assertSuccessful();
        $this->assertDatabaseCount('circle_locations', 0);
        $this->postJson('/circles/locations/start', $this->position($circle))->assertOk();
        $user->delete();
        $this->assertDatabaseCount('circle_locations', 0);
    }
}
