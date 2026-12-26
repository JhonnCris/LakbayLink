<?php

namespace Tests\Feature;

use App\Domains\Destinations\Models\Destination;
use App\Domains\Discovery\DestinationDiscoveryService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DiscoveryTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_homepage_loads_database_driven_collections_and_categories(): void
    {
        $response = $this->get('/');

        $response->assertStatus(200);
        $response->assertSee('Slow days in Samal');
        $response->assertSee('Coffee &amp; quiet corners', false);
        $response->assertSee('Restaurants &amp; dining', false);
        $response->assertSee('Cultural &amp; historical', false);
        $response->assertSee('Entertainment &amp; recreation', false);
    }

    public function test_unpublished_destination_is_strictly_hidden_everywhere(): void
    {
        $this->get('/destinations/unpublished-draft-cafe')->assertStatus(404);
        $this->get('/api/destinations/unpublished-draft-cafe/preview')->assertStatus(404);

        $this->get('/explore')->assertDontSee('Unpublished Draft Roaster');
        $this->get('/compare?items=unpublished-draft-cafe')->assertDontSee('Unpublished Draft Roaster');
    }

    public function test_name_search_survives_filters_and_place_names_containing_city_keywords(): void
    {
        $search = app(DestinationDiscoveryService::class);
        $result = $search->search(['q' => 'Kapeweños', 'cat' => 'cafes']);
        $this->assertSame(1, $result['destinations']->total());
        $this->assertSame('kapewenos-roastery-demo', $result['destinations']->first()->slug);
        $missing = $search->search(['q' => 'NoSuchRoastery', 'budget' => '500']);
        $this->assertTrue($missing['has_published_catalog']);
        $this->assertSame(0, $missing['destinations']->total());
        $this->assertCount(0, $missing['needs_confirmation']);

        Destination::where('slug', 'kapewenos-roastery-demo')->update(['official_name' => 'Roastery Davao City']);
        $this->assertSame(1, $search->search(['q' => 'roastery davao city'])['destinations']->total());
        $this->assertSame(0, $search->search(['q' => 'Roastery Davao City', 'area' => 'samal-island'])['destinations']->total());
    }

    public function test_bisaya_query_returns_multi_category_samal_results_without_inventing_cap(): void
    {
        $response = $this->get('/explore?q='.urlencode('Kanang barato lang sa Samal'));

        $response->assertStatus(200);
        $response->assertSee('Babak Pier Seafood Grill (Sample)');
        $response->assertSee('Bluejaz Beach Resort (Sample)');
        $response->assertSee('Villa Amparo Garden Beach (Sample)');
        $response->assertSee('Try under ₱500');
    }

    public function test_live_results_keep_search_filters_but_never_send_visitors_to_json(): void
    {
        $live = $this->getJson('/explore?partial=1&area=davao-city')->assertOk();
        $this->assertStringNotContainsString('partial=', $live->json('results_html'));
        $this->assertLessThanOrEqual(5, count($live->json('places')));
        $intent = $this->getJson('/explore?partial=1&q=Kanang+barato+lang+sa+Samal&page=2')->assertOk()->json('intent_html');
        $this->assertStringContainsString('budget=500', $intent);
        $this->assertStringNotContainsString('partial=', $intent);
        $this->assertStringNotContainsString('page=', $intent);

        $this->get('/explore?cat=cafes&q=cafe&partial=1&page=2')->assertViewIs('explore');
        $this->get('/explore?preview=1&q=coffee')->assertViewIs('explore');
        $page = app(DestinationDiscoveryService::class)->search(['area' => 'davao-city'], 1)['destinations'];
        $this->assertStringContainsString('area=davao-city', $page->nextPageUrl());
    }

    public function test_previews_match_specific_food_offers_and_respect_publication_and_location(): void
    {
        Destination::where('slug', 'huckleberry-heritage-dining-demo')->update(['summary' => 'Buffet and unlimited chicken wings.']);
        Destination::where('slug', 'unpublished-draft-cafe')->update(['summary' => 'Unli wings and buffet.']);
        foreach (['unli wings', 'eat all you can food places', 'all-you-can-eat'] as $query) {
            $url = '/explore?cat=dining&q='.urlencode($query);
            $this->getJson($url.'&preview=1')->assertJsonCount(1, 'places')
                ->assertJsonPath('places.0.url', '/destinations/huckleberry-heritage-dining-demo');
            $this->getJson($url.'&partial=1')->assertJsonCount(1, 'places')
                ->assertJsonPath('places.0.name', 'Huckleberry Southern Kitchen (Sample)');
        }
        $this->getJson('/explore?q=unli+wings&preview=1&area=samal-island')->assertJsonCount(0, 'places')
            ->assertJsonCount(1, 'maps')->assertJsonPath('maps.Samal Island', 'https://www.google.com/maps/search/?api=1&query=unli%20wings%20Samal%20Island%2C%20Philippines');
        Destination::where('slug', 'huckleberry-heritage-dining-demo')->update(['summary' => 'Chicken wings sold by the piece.']);
        $this->getJson('/explore?q=unli+wings&preview=1')->assertJsonCount(0, 'places');
    }

    public function test_review_search_and_preview_identify_the_specific_branch(): void
    {
        Destination::where('slug', 'kapewenos-roastery-demo')->update([
            'official_name' => 'Green Coffee (Diversion)', 'address_line' => 'Matina Balusong, Davao City',
        ]);
        $this->getJson('/explore?q=Green+Coffee&preview=1')->assertJsonCount(1, 'places')
            ->assertJsonPath('places.0.location', 'Matina Balusong, Davao City');
        $this->get('/explore?q=Green+Coffee')->assertSee(rawurlencode('Green Coffee (Diversion) Matina Balusong, Davao City Philippines'));
    }

    public function test_directions_use_the_destination_only_and_fall_back_to_its_address_without_coordinates(): void
    {
        $path = '/destinations/kapewenos-roastery-demo';
        $directions = 'https://www.google.com/maps/dir/?api=1&destination=';
        $this->get($path)->assertSee($directions.rawurlencode('7.0842,125.6131'))->assertDontSee('origin=');
        Destination::where('slug', 'kapewenos-roastery-demo')->update(['latitude' => null, 'longitude' => null]);
        $this->get($path)->assertSee($directions.rawurlencode('Kapeweños Roastery (Sample) Obrero District, Davao City Philippines'));
    }

    public function test_map_catalog_and_preview_respect_filters_and_publication(): void
    {
        $url = '/api/destinations/kapewenos-roastery-demo/preview';
        $this->getJson($url)->assertOk()->assertJsonPath('point.lat', 7.0842)
            ->assertJsonStructure(['name', 'address', 'category', 'hours', 'photos', 'price', 'sources', 'directions']);
        $results = $this->getJson('/explore?map=1&cat=cafes&q=Kapeweños')->assertOk();
        $results->assertJsonCount(1, 'markers')->assertJsonPath('markers.0.slug', 'kapewenos-roastery-demo');
        $this->getJson('/explore?map=1&area=samal-island&q=Kapeweños')->assertJsonCount(0, 'markers');
        $this->getJson('/explore?map=1')->assertDontSee('unpublished-draft-cafe');
        Destination::where('slug', 'kapewenos-roastery-demo')->update(['latitude' => 0, 'longitude' => 0]);
        $this->getJson($url)->assertJsonPath('point', null);
        Destination::where('slug', 'kapewenos-roastery-demo')->update(['publication_status' => 'draft']);
        $this->getJson($url)->assertNotFound();
    }

    public function test_reviewed_location_is_bound_to_the_specific_address_and_verification(): void
    {
        $place = Destination::where('slug', 'kapewenos-roastery-demo')->firstOrFail();
        $place->fill([
            'official_name' => 'Philippine Eagle Center',
            'latitude' => 7.1849,
            'longitude' => 125.4153,
            'slug' => 'philippine-eagle-center-c55334',
            'address_line' => 'Purok 5, Malagos, Baguio District, Davao City, Davao Region',
            'verification_status' => 'verified',
        ]);
        $place->is_sample_data = false;
        $this->assertSame('node/747886405', $place->mapPoint()['source']);
        $place->address_line = 'A different address';
        $this->assertNull($place->mapPoint());
        $place->verification_status = 'disputed';
        $this->assertNull($place->mapPoint());
    }

    public function test_explicit_english_query_enforces_mandatory_constraints(): void
    {
        $response = $this->get('/explore?q='.urlencode('Quiet café in Davao with Wi-Fi under ₱500'));

        $response->assertStatus(200);
        $response->assertSee('Kapeweños Roastery (Sample)');
        $response->assertSee("Tola's Backyard Café (Sample)");
        $response->assertDontSee('Babak Pier Seafood Grill');
        $response->assertDontSee('Pearl Farm Beach Resort');
    }

    public function test_destination_detail_shows_price_unit_and_confirmation_states(): void
    {
        $response = $this->get('/destinations/kapewenos-roastery-demo');

        $response->assertStatus(200);
        $response->assertSee('Kapeweños Roastery (Sample)');
        $response->assertSee('per person');
        $response->assertSee('Available');
        $response->assertSee('Unconfirmed');
        $response->assertSee('Sources and travel information')->assertDontSee('Destination descriptions are preserved');
    }

    public function test_quick_preview_api_returns_structured_json(): void
    {
        $response = $this->getJson('/api/destinations/pearl-farm-cove-demo/preview');

        $response->assertStatus(200)
            ->assertJsonPath('slug', 'pearl-farm-cove-demo')
            ->assertJsonPath('is_sample_data', true)
            ->assertJsonStructure(['name', 'category', 'location', 'price', 'image', 'amenities', 'detail_url']);
    }

    public function test_compare_page_displays_distinct_price_units(): void
    {
        $response = $this->get('/compare?items=kapewenos-roastery-demo,villa-amparo-samal-demo');

        $response->assertStatus(200);
        $response->assertSee('Kapeweños Roastery (Sample)');
        $response->assertSee('per person');
        $response->assertSee('Villa Amparo Garden Beach (Sample)');
        $response->assertSee('per night');
    }

    public function test_negative_budget_validation_fails(): void
    {
        $response = $this->get('/explore?budget=-500');
        $response->assertSessionHasErrors('budget');
    }
}
