<?php

namespace Tests\Feature;

use App\Domains\Destinations\Models\Destination;
use App\Domains\Shared\Security\SafeUrlValidator;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class AdminVerificationTest extends TestCase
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

    public function test_admin_routes_block_guests_and_non_admin_tourists(): void
    {
        $this->get('/admin')->assertRedirect('/login');

        $tourist = User::factory()->create();
        $this->actingAs($tourist)->get('/admin')->assertStatus(403);
        $this->actingAs($tourist)->get('/admin/queue')->assertStatus(403);
        $this->actingAs($tourist)->get('/admin/sources')->assertStatus(403);
    }

    public function test_ssrf_validator_blocks_private_loopback_and_non_http_urls(): void
    {
        $v = new SafeUrlValidator();
        $this->assertFalse($v->isAllowed('http://127.0.0.1/admin'));
        $this->assertFalse($v->isAllowed('http://localhost:8000'));
        $this->assertFalse($v->isAllowed('http://169.254.169.254/latest/meta-data/'));
        $this->assertFalse($v->isAllowed('http://10.0.0.5/internal'));
        $this->assertFalse($v->isAllowed('file:///etc/passwd'));
        $this->assertTrue($v->isAllowed('https://tourism.gov.ph/davao'));
    }

    public function test_admin_source_registry_rejects_ssrf_url_and_accepts_public_url(): void
    {
        $admin = $this->makeAdmin();

        $this->actingAs($admin)->post('/admin/sources', [
            'name' => 'Bad Localhost Source',
            'source_type' => 'official_website',
            'base_url' => 'http://127.0.0.1:9000/secret',
            'reliability_tier' => 'standard',
        ])->assertSessionHasErrors('base_url');

        $this->actingAs($admin)->post('/admin/sources', [
            'name' => 'DOT Region XI',
            'source_type' => 'official_tourism',
            'base_url' => 'https://tourism.gov.ph',
            'reliability_tier' => 'authoritative',
        ])->assertRedirect();

        $this->assertDatabaseHas('information_sources', ['name' => 'DOT Region XI']);
        $this->assertDatabaseHas('audit_logs', ['action' => 'source.created']);
    }

    public function test_publication_workflow_immediately_exposes_and_hides_destination(): void
    {
        $admin = $this->makeAdmin();
        $draft = Destination::where('slug', 'unpublished-draft-cafe')->firstOrFail();

        // Initially hidden
        $this->get('/destinations/unpublished-draft-cafe')->assertStatus(404);

        $this->actingAs($admin)->get('/admin/queue')->assertOk()
            ->assertSee($draft->official_name)
            ->assertSee('Review evidence')
            ->assertSee('Approve & publish');

        // Admin approves & publishes
        $this->actingAs($admin)->post("/admin/destinations/{$draft->id}/publication", [
            'to_status' => 'published',
            'reason' => 'Verified details',
        ])->assertRedirect();

        // Immediately publicly visible
        $this->get('/destinations/unpublished-draft-cafe')->assertStatus(200);
        $this->assertDatabaseHas('publication_records', ['destination_id' => $draft->id, 'to_status' => 'published']);
        $this->assertDatabaseHas('audit_logs', ['action' => 'destination.published', 'entity_id' => $draft->id]);

        // Admin unpublishes
        $this->actingAs($admin)->post("/admin/destinations/{$draft->id}/publication", [
            'to_status' => 'draft',
            'reason' => 'Needs price recheck',
        ])->assertRedirect();

        // Immediately hidden again
        $this->get('/destinations/unpublished-draft-cafe')->assertStatus(404);
    }

    public function test_duplicate_scan_flags_same_name_same_city_and_writes_audit_log(): void
    {
        $admin = $this->makeAdmin();
        $orig = Destination::firstOrFail();
        $copy = $orig->replicate();
        $copy->slug = $orig->slug.'-dup-test';
        $copy->save();

        $this->actingAs($admin)->post('/admin/duplicates/scan')->assertRedirect();

        $this->assertDatabaseHas('duplicate_candidates', [
            'destination_a_id' => $orig->id,
            'destination_b_id' => $copy->id,
            'status' => 'pending',
        ]);
        $this->assertDatabaseHas('audit_logs', ['action' => 'duplicates.scanned']);
    }

    public function test_verified_real_catalog_seeder_publishes_eligible_destinations_and_archives_closed_ones(): void
    {
        $cityId = \Illuminate\Support\Facades\DB::table('cities')->where('slug', 'davao-city')->value('id');
        $catId = \Illuminate\Support\Facades\DB::table('destination_categories')->where('slug', 'nature')->value('id');
        $hotelCatId = \Illuminate\Support\Facades\DB::table('destination_categories')->where('slug', 'hotels')->value('id');

        $realOpen = Destination::create([
            'city_id' => $cityId,
            'primary_category_id' => $catId,
            'official_name' => 'Philippine Eagle Center',
            'slug' => 'philippine-eagle-center-c55334',
            'summary' => 'Forested conservation breeding facility.',
            'publication_status' => 'draft',
            'verification_status' => 'unverified',
            'is_sample_data' => false,
        ]);

        $realClosed = Destination::create([
            'city_id' => $cityId,
            'primary_category_id' => $hotelCatId,
            'official_name' => 'Marco Polo Davao',
            'slug' => 'marco-polo-davao-7d5a82',
            'summary' => 'Former city hotel.',
            'publication_status' => 'draft',
            'verification_status' => 'unverified',
            'is_sample_data' => false,
        ]);

        $this->seed(\Database\Seeders\VerifiedRealCatalogSeeder::class);

        $realOpen->refresh();
        $realClosed->refresh();

        $this->assertSame('published', $realOpen->publication_status);
        $this->assertSame('verified', $realOpen->verification_status);
        $this->assertSame('open', $realOpen->operating_status);
        $this->assertNotNull($realOpen->latitude);
        $this->assertTrue($realOpen->prices()->exists());
        $this->assertTrue($realOpen->operatingHours()->exists());
        $this->assertTrue($realOpen->verificationRecords()->exists());

        $this->assertSame('archived', $realClosed->publication_status);
        $this->assertSame('permanently_closed', $realClosed->operating_status);

        // Visible across public discovery, detail, compare, and guest trip planner; closed remains 404
        $this->get('/explore?q=Philippine+Eagle')->assertOk()->assertSee('Philippine Eagle Center');
        $this->get('/destinations/philippine-eagle-center-c55334')->assertOk()->assertSee('Philippine Eagle Center');
        $this->get('/compare?items=philippine-eagle-center-c55334')->assertOk()->assertSee('Philippine Eagle Center');
        $this->get('/my-trips')->assertOk()->assertSee('philippine-eagle-center-c55334', false);
        $this->get('/destinations/marco-polo-davao-7d5a82')->assertStatus(404);
    }
}
