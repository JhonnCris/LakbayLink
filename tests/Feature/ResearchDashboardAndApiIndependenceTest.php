<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class ResearchDashboardAndApiIndependenceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    private function makeAdmin(): User
    {
        $admin = User::factory()->create();
        $roleId = DB::table('roles')->where('name', 'admin')->value('id');
        DB::table('role_user')->insert(['role_id' => $roleId, 'user_id' => $admin->id, 'assigned_at' => now()]);

        return $admin;
    }

    public function test_admin_research_dashboard_enforces_rbac_and_excludes_sample_data(): void
    {
        $this->get('/admin/research')->assertRedirect('/login');

        $tourist = User::factory()->create();
        $this->actingAs($tourist)->get('/admin/research')->assertStatus(403);

        $catId = DB::table('destination_categories')->where('slug', 'cafes')->value('id');
        $cityId = DB::table('cities')->where('slug', 'davao-city')->value('id');

        DB::table('destinations')->insert([
            'city_id' => $cityId,
            'primary_category_id' => $catId,
            'official_name' => 'Real Verified Test Cafe',
            'slug' => 'real-verified-test-cafe',
            'publication_status' => 'published',
            'verification_status' => 'verified',
            'operating_status' => 'open',
            'is_sample_data' => false,
            'last_verified_at' => now()->subDays(120),
            'published_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $admin = $this->makeAdmin();
        $response = $this->actingAs($admin)->get('/admin/research');
        $response->assertOk();
        $response->assertSee('Research &amp; data completeness', false);
        $response->assertSee('1 stale', false);
        $response->assertSee('1 / 125', false);
        $this->assertGreaterThan(0, $response->viewData('storage')['destinations_files']);
    }

    public function test_core_public_workflows_operate_without_external_http_apis(): void
    {
        Http::preventStrayRequests();

        $catId = DB::table('destination_categories')->where('slug', 'beaches')->value('id');
        $cityId = DB::table('cities')->where('slug', 'samal-island')->value('id');

        $slug = 'api-independent-samal-beach';
        DB::table('destinations')->insert([
            'city_id' => $cityId,
            'primary_category_id' => $catId,
            'official_name' => 'API Independent Samal Beach',
            'slug' => $slug,
            'summary' => 'Local PostgreSQL-backed test destination.',
            'publication_status' => 'published',
            'verification_status' => 'verified',
            'operating_status' => 'open',
            'is_sample_data' => false,
            'published_at' => now(),
            'last_verified_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->get('/')->assertOk();
        $this->get('/explore')->assertOk();
        $this->get('/compare')->assertOk();
        $this->get('/my-trips')->assertOk();
        $this->get("/destinations/{$slug}")->assertOk()->assertSee('API Independent Samal Beach');
        $interpret = $this->getJson('/api/interpret?q='.urlencode('Kanang barato lang sa Samal'))
            ->assertOk()
            ->assertJsonStructure(['raw_query', 'explicit', 'soft', 'exclusions', 'unspecified']);

        $this->assertNotEmpty($interpret->json('explicit'));
        $this->assertNotEmpty($interpret->json('soft'));
        $this->assertNull($interpret->json('budget_detail'));
    }
}
