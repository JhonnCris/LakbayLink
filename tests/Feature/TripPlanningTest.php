<?php

namespace Tests\Feature;

use App\Domains\TripPlanning\Models\Itinerary;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TripPlanningTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_guest_cannot_access_private_trip_workspace(): void
    {
        $this->get('/trips')->assertRedirect('/login');
        $this->get('/saved')->assertRedirect('/login');
    }

    public function test_user_can_create_trip_add_places_reorder_and_calculate_budget(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->post('/trips', ['title' => 'Samal Weekend', 'travelers_count' => 2, 'budget_limit_php' => 5000])
            ->assertRedirect();

        $trip = Itinerary::where('user_id', $user->id)->firstOrFail();
        $day = $trip->days()->firstOrFail();

        // Add destination + custom group transport
        $this->actingAs($user)->post("/trips/{$trip->id}/activities", [
            'itinerary_day_id' => $day->id,
            'destination_slug' => 'bluejaz-beach-resort-demo',
        ])->assertRedirect();

        $this->actingAs($user)->post("/trips/{$trip->id}/activities", [
            'itinerary_day_id' => $day->id,
            'title' => 'Ferry & tricycle',
            'custom_cost_php' => 500,
            'price_unit' => 'per_group',
        ])->assertRedirect();

        $activities = $day->activities()->orderBy('sort_order')->get();
        $this->assertCount(2, $activities);

        // Move second activity up
        $this->actingAs($user)
            ->post("/trips/{$trip->id}/activities/{$activities[1]->id}/move", ['direction' => 'up'])
            ->assertRedirect();

        $reordered = $day->activities()->orderBy('sort_order')->get();
        $this->assertSame('Ferry & tricycle', $reordered[0]->title);

        // Verify trip page renders estimated budget (Bluejaz ₱200–450 × 2 + ₱500 = ₱900–₱1,400)
        $this->actingAs($user)
            ->get("/trips/{$trip->id}")
            ->assertStatus(200)
            ->assertSee('₱900–₱1,400');
    }

    public function test_ownership_authorization_blocks_other_users(): void
    {
        $owner = User::factory()->create();
        $stranger = User::factory()->create();

        $trip = Itinerary::create(['user_id' => $owner->id, 'title' => 'Private Trip']);

        $this->actingAs($stranger)->get("/trips/{$trip->id}")->assertStatus(403);
        $this->actingAs($stranger)->delete("/trips/{$trip->id}")->assertStatus(403);
    }

    public function test_share_link_creation_privacy_and_revocation(): void
    {
        $owner = User::factory()->create();
        $trip = Itinerary::create(['user_id' => $owner->id, 'title' => 'Davao Escape', 'budget_limit_php' => 8000]);
        $trip->days()->create(['day_number' => 1, 'title' => 'Day 1']);

        $this->actingAs($owner)->post("/trips/{$trip->id}/share", [
            'action' => 'enable',
            'include_budget' => '0',
            'include_notes' => '0',
        ])->assertRedirect();

        $trip->refresh();
        $this->assertTrue($trip->isActivelyShared());

        $sharedRes = $this->get("/shared/{$trip->share_token}");
        $sharedRes->assertStatus(200)
            ->assertHeader('X-Robots-Tag', 'noindex, nofollow')
            ->assertSee('Davao Escape')
            ->assertDontSee('Estimated total');

        $token = $trip->share_token;
        $this->actingAs($owner)->post("/trips/{$trip->id}/share", ['action' => 'revoke'])->assertRedirect();
        $this->get("/shared/{$token}")->assertStatus(404);
    }

    public function test_saved_destination_toggle_and_guest_merge(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->postJson('/api/saved/kapewenos-roastery-demo/toggle')
            ->assertOk()
            ->assertJson(['saved' => true]);

        $this->actingAs($user)
            ->postJson('/api/saved/merge', ['slugs' => ['kapewenos-roastery-demo', 'pearl-farm-cove-demo', 'unpublished-draft-cafe']])
            ->assertOk()
            ->assertJson(['merged' => 1]); // only pearl-farm added (kapewenos duplicate, draft excluded!)

        $this->actingAs($user)
            ->get('/saved')
            ->assertOk()
            ->assertSee('Kapeweños Roastery (Sample)')
            ->assertSee('Pearl Farm Beach Resort (Sample)');
    }
}
