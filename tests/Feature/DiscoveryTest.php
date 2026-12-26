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
