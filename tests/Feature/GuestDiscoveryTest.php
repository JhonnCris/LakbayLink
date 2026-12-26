<?php

namespace Tests\Feature;

use App\Domains\Destinations\Models\Destination;
use App\Domains\Destinations\ReviewedPhotography;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\ReviewedPhotographySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class GuestDiscoveryTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_discovery_works_without_an_account_or_email_delivery(): void
    {
        Mail::fake();
        $before = User::count();
        $this->get('/')->assertOk()->assertSee('id="categories"', false);
        $this->get('/?area[]=unsupported')->assertOk()->assertDontSee('discoveryComposer(unsupported', false);
        $this->get('/?area=samal-island')->assertSee("discoveryComposer('samal-island')", false);
        $this->get('/explore?cat=cafes')->assertOk()->assertSee('Kapeweños');
        $this->get('/destinations/kapewenos-roastery-demo')->assertOk()->assertSee('Sources and travel information');
        $this->postJson('/api/saved/kapewenos-roastery-demo/toggle')->assertUnauthorized();
        $this->assertDatabaseCount('users', $before);
        $this->actingAs(User::factory()->unverified()->create());
        $this->get('/explore')->assertOk();
        $this->get('/destinations/kapewenos-roastery-demo')->assertOk();
        $this->postJson('/api/saved/kapewenos-roastery-demo/toggle')->assertForbidden();
        $this->assertDatabaseCount('saved_destinations', 0);
        $this->actingAs(User::factory()->create());
        $this->postJson('/api/saved/kapewenos-roastery-demo/toggle')->assertOk();
        Mail::assertNothingSent();
    }

    public function test_return_link_keeps_search_but_does_not_accept_an_external_origin(): void
    {
        $return = url('/explore').'?cat=cafes';
        $this->get(route('login', ['intended' => $return]))->assertSessionHas('url.intended', $return);
        $this->get(route('login', ['intended' => 'https://example.org/']))->assertSessionHas('url.intended', $return);
    }

    public function test_reviewed_photo_requires_exact_published_identity_and_is_idempotent(): void
    {
        $photo = app(ReviewedPhotography::class)->manifest()[0];
        $place = Destination::where('slug', 'kapewenos-roastery-demo')->firstOrFail();
        $place->update(['slug' => $photo['slug'], 'is_sample_data' => false]);
        $this->seed(ReviewedPhotographySeeder::class);
        $this->assertDatabaseMissing('destination_media', ['source_url' => $photo['source']]);
        $place->update(['official_name' => $photo['name'], 'publication_status' => 'draft']);
        $this->seed(ReviewedPhotographySeeder::class);
        $this->assertDatabaseMissing('destination_media', ['source_url' => $photo['source']]);
        $place->update(['publication_status' => 'published', 'verification_status' => 'verified']);
        $this->seed(ReviewedPhotographySeeder::class);
        $this->seed(ReviewedPhotographySeeder::class);
        $image = $place->media()->where('source_url', $photo['source'])->sole();
        $this->assertStringEndsWith('.cards.webp', $image->displayUrl());
        $this->assertStringEndsWith('.details.webp', $image->displayUrl(true));
        $this->get('/destinations/'.$place->slug)->assertOk()->assertSee($photo['author'])->assertSee($photo['license']);
    }
}
