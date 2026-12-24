<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class FoundationTest extends TestCase
{
    use RefreshDatabase;

    public function test_homepage_renders_with_security_headers(): void
    {
        $response = $this->get('/');

        $response->assertStatus(200);
        $response->assertSee('LakbayLink');
        $response->assertSee('Discover places that feel right for you.');
        $response->assertHeader('X-Content-Type-Options', 'nosniff');
        $response->assertHeader('X-Frame-Options', 'SAMEORIGIN');
        $response->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
    }

    public function test_explore_route_interprets_bisaya_query_transparently(): void
    {
        $response = $this->get('/explore?q='.urlencode('Kanang barato lang sa Samal'));

        $response->assertStatus(200);
        $response->assertSee('Samal Island');
        $response->assertSee('Affordable options');
        $response->assertSee('Try under ₱500');
    }

    public function test_api_interpret_endpoint_returns_structured_intent(): void
    {
        $response = $this->getJson('/api/interpret?q='.urlencode('Quiet café in Davao with Wi-Fi under ₱500'));

        $response->assertStatus(200)
            ->assertJsonPath('is_ambiguous', false)
            ->assertJsonFragment(['key' => 'category', 'value' => 'cafes'])
            ->assertJsonFragment(['key' => 'budget', 'value' => 500])
            ->assertJsonFragment(['key' => 'amenity', 'value' => 'wifi']);
    }

    public function test_core_bcnf_tables_exist(): void
    {
        foreach ([
            'countries', 'regions', 'cities',
            'roles', 'permissions', 'audit_logs',
            'destination_categories', 'amenities', 'atmosphere_attributes', 'price_units',
            'destinations', 'destination_amenities', 'destination_prices',
            'media_licenses', 'destination_media',
            'information_sources', 'source_observations', 'verification_records', 'publication_records',
            'saved_destinations', 'user_collections', 'itineraries', 'itinerary_days', 'itinerary_activities',
        ] as $table) {
            $this->assertTrue(Schema::hasTable($table), "Missing expected table: {$table}");
        }
    }
}
