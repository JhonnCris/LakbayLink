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

    public function test_unknown_prices_do_not_look_free_in_saved_shared_or_printed_trips(): void
    {
        $owner = User::factory()->create();
        $trip = Itinerary::create(['user_id' => $owner->id, 'title' => 'Cost check', 'budget_limit_php' => 500]);
        $day = $trip->days()->create(['day_number' => 1, 'title' => 'Day 1']);
        $url = "/trips/{$trip->id}";
        $this->actingAs($owner)->post("$url/activities", ['itinerary_day_id' => $day->id, 'title' => 'Transfer'])->assertRedirect();
        $this->post("$url/activities", ['itinerary_day_id' => $day->id, 'title' => 'Transfer', 'price_unit' => 'unknown_unit'])->assertSessionHasErrors('price_unit');
        $this->get('/trips')->assertSee('Cost unknown');
        $this->get($url)->assertSee('Cost unknown')->assertSee('Unknown until costs are complete');
        $this->get("$url/print")->assertSee('Cost unknown');
        $this->post("$url/share", ['action' => 'enable', 'include_budget' => '1'])->assertRedirect();
        $this->get('/shared/'.$trip->refresh()->share_token)->assertSee('Cost unknown');
        $this->post("$url/activities", ['itinerary_day_id' => $day->id, 'title' => 'Walk', 'custom_cost_php' => 0])->assertRedirect();
        $this->get("$url/print")->assertSee('₱0 · Partial estimate');
        $transfer = $day->activities()->where('title', 'Transfer')->firstOrFail();
        $this->delete("$url/activities/{$transfer->id}")->assertRedirect();
        $this->get("$url/print")->assertSee('₱0')->assertDontSee('Partial estimate');
        $this->actingAs(User::factory()->create())->get("$url/print")->assertForbidden();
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

        $this->get('/destinations/kapewenos-roastery-demo')->assertViewHas('isSaved', true);
        $this->actingAs(User::factory()->create())->get('/destinations/kapewenos-roastery-demo')->assertViewHas('isSaved', false);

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

    public function test_guest_trip_drafts_merge_into_account_without_duplicates(): void
    {
        $this->get('/my-trips')->assertViewHas('catalogDestinations', function ($catalog): bool {
            $price = $catalog->firstWhere('slug', 'pearl-farm-cove-demo');

            return $price['price_php'] === 2500.0 && $price['price_max_php'] === 4500.0 && $price['price_unit'] === 'day_tour';
        });
        $user = User::factory()->create(['email_verified_at' => now()]);

        $payload = [
            'trips' => [
                [
                    'title' => 'Samal Coastal Weekend',
                    'travelers_count' => 2,
                    'start_date' => '2026-07-10',
                    'end_date' => '2026-07-12',
                    'days' => [
                        [
                            'day_number' => 1,
                            'title' => 'Day 1',
                            'items' => [
                                ['slug' => 'pearl-farm-cove-demo', 'estimated_cost_php' => 4500],
                                ['title' => 'Ferry terminal transfer', 'estimated_cost_php' => 150],
                            ],
                        ],
                    ],
                ],
            ],
        ];

        $this->actingAs($user)->postJson('/api/trips/merge-guest', $payload)
            ->assertUnprocessable()->assertJsonValidationErrors('confirmed');
        $this->assertDatabaseMissing('itineraries', ['title' => 'Samal Coastal Weekend']);
        $payload['confirmed'] = true;
        $this->actingAs($user)
            ->postJson('/api/trips/merge-guest', $payload)
            ->assertOk()
            ->assertJson(['merged' => 1, 'merged_indexes' => [0]]);

        // Re-submitting the same guest trip must not create a duplicate
        $this->actingAs($user)
            ->postJson('/api/trips/merge-guest', $payload)
            ->assertOk()
            ->assertJson(['merged' => 0]);

        $this->assertSame(1, Itinerary::where('user_id', $user->id)->where('title', 'Samal Coastal Weekend')->count());
        $trip = Itinerary::where('user_id', $user->id)->where('title', 'Samal Coastal Weekend')->firstOrFail();
        $this->assertSame(2, $trip->days()->firstOrFail()->activities()->count());
        $this->assertSame('private', $trip->visibility);
        $this->assertDatabaseHas('itinerary_activities', [
            'itinerary_day_id' => $trip->days()->firstOrFail()->id,
            'title' => 'Pearl Farm Beach Resort (Sample)',
            'is_custom' => false,
            'estimated_min_centavos' => 250000,
            'estimated_max_centavos' => 450000,
            'price_unit' => 'day_tour',
        ]);
        $this->assertSame(2, $trip->nights_count);
        $this->assertDatabaseHas('itinerary_activities', ['title' => 'Ferry terminal transfer', 'estimated_min_centavos' => 15000]);
    }

    public function test_guest_trip_merge_preserves_skipped_and_invalid_drafts_and_handles_unpublished_destinations(): void
    {
        $user = User::factory()->create(['email_verified_at' => now()]);
        Itinerary::create(['user_id' => $user->id, 'title' => 'Existing Trip']);

        $payload = [
            'confirmed' => true,
            'trips' => [
                [
                    'title' => 'Existing Trip', // Duplicate title -> skipped, index 0 preserved
                    'days' => [['day_number' => 1, 'items' => []]],
                ],
                [
                    'title' => 'Invalid Dates Trip', // end_date < start_date -> skipped, index 1 preserved
                    'start_date' => '2026-08-10',
                    'end_date' => '2026-08-05',
                    'days' => [['day_number' => 1, 'items' => []]],
                ],
                [
                    'title' => 'Davao Heritage Walk', // Valid -> merged, index 2
                    'travelers_count' => 3,
                    'days' => [
                        [
                            'day_number' => 1,
                            'title' => 'Day 1',
                            'items' => [
                                ['slug' => 'unpublished-draft-cafe', 'title' => 'Unpublished Stop', 'estimated_cost_php' => 250],
                                ['slug' => 'kapewenos-roastery-demo', 'estimated_cost_php' => 300],
                            ],
                        ],
                    ],
                ],
            ],
        ];

        $payload['trips'][] = ['title' => 'Incomplete', 'days' => [['day_number' => 1, 'items' => [
            ['title' => 'Keep this stop'], ['slug' => 'unresolved-stop'],
        ]]]];
        $this->actingAs($user)
            ->postJson('/api/trips/merge-guest', $payload)
            ->assertOk()
            ->assertJson(['merged' => 1, 'merged_indexes' => [2]]);
        $this->assertDatabaseMissing('itineraries', ['title' => 'Incomplete']);

        $mergedTrip = Itinerary::where('user_id', $user->id)->where('title', 'Davao Heritage Walk')->firstOrFail();
        $activities = $mergedTrip->days()->firstOrFail()->activities()->orderBy('sort_order')->get();
        $this->assertCount(2, $activities);
        $this->assertNull($activities[0]->destination_id);
        $this->assertTrue($activities[0]->is_custom);
        $this->assertNotNull($activities[1]->destination_id);
        $this->assertFalse($activities[1]->is_custom);
    }
}
