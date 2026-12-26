<?php

namespace Tests\Feature;

use App\Domains\Administration\SourceCollectionService;
use App\Domains\Administration\TotpMfaService;
use App\Domains\Destinations\Models\Destination;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class SourceCollectionAndMfaTest extends TestCase
{
    use RefreshDatabase;

    public function test_photo_leads_are_deduplicated_and_never_downloaded_or_published(): void
    {
        Http::fake();
        $image = ['contentUrl' => 'https://example.org/park.jpg', 'creator' => ['name' => 'Local artist'], 'license' => 'https://creativecommons.org/licenses/by/4.0/'];
        $body = json_encode(['name' => 'Park', 'image' => [$image, $image, 'https://127.0.0.1/x', 'https://example.org/private?token=x', 'javascript:alert(1)']], JSON_THROW_ON_ERROR);
        $service = app(SourceCollectionService::class);
        $count = DB::table('destination_media')->count();
        $rows = $service->extractRecords($body, 'application/json', 'https://example.org/');
        $this->assertSame([['url' => $image['contentUrl'], 'author' => 'Local artist', 'license' => $image['license']]], $rows[0]['photo_candidates']);
        $html = '<title>Park</title><meta property="og:image" content="https://example.org/park.jpg">';
        $this->assertNull($service->extractRecords($html, 'text/html', 'https://example.org/')[0]['photo_candidates'][0]['license']);
        $this->assertDatabaseCount('destination_media', $count);
        Http::assertNothingSent();
    }

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_failed_feed_rolls_back_partial_records_and_signals_the_scheduler_without_leaking_errors(): void
    {
        DB::table('information_sources')->update(['is_active' => false]);
        $id = DB::table('information_sources')->insertGetId([
            'name' => 'Controlled failure', 'source_type' => 'official_website',
            'base_url' => 'http://127.0.0.1/fixture', 'is_active' => true,
        ]);
        $this->artisan('lakbay:collect-sources')->assertFailed();
        $collector = app(SourceCollectionService::class);
        $this->assertSame('failed', $collector->collect($id, '{', 'application/json')['status']);
        Destination::creating(function (Destination $place) {
            if ($place->official_name === 'Second fixture') {
                throw new \RuntimeException('private-test-marker');
            }
        });
        $data = [['name' => 'First fixture', 'address' => 'Davao City'], ['name' => 'Second fixture', 'address' => 'Davao City']];
        $result = $collector->collect($id, json_encode($data), 'application/json');
        $this->assertSame('failed', $result['status']);
        $this->assertDatabaseMissing('destinations', ['official_name' => 'First fixture']);
        $this->assertDatabaseMissing('source_observations', ['information_source_id' => $id]);
        $this->assertStringNotContainsString('private-test-marker', json_encode([
            $result, DB::table('source_collection_jobs')->pluck('error_message'), DB::table('audit_logs')->pluck('changes'),
        ]));
        $retry = $collector->collect($id, json_encode([$data[0]]), 'application/json');
        $this->assertSame(1, $retry['extracted']);
        $this->assertDatabaseHas('destinations', ['official_name' => 'First fixture', 'publication_status' => 'draft']);
    }

    private function makeAdmin(): User
    {
        $admin = User::factory()->create();
        $roleId = DB::table('roles')->where('name', 'admin')->value('id');
        DB::table('role_user')->insert(['role_id' => $roleId, 'user_id' => $admin->id, 'assigned_at' => now()]);

        return $admin;
    }

    public function test_collection_requires_an_active_feed_and_an_in_scope_location_for_new_places(): void
    {
        $collector = app(SourceCollectionService::class);
        $id = DB::table('information_sources')->insertGetId([
            'name' => 'Scope test',
            'source_type' => 'official_website',
            'is_active' => true,
        ]);
        $this->assertSame(0, $collector->collect($id)['job_id']);
        DB::table('information_sources')->where('id', $id)->update(['base_url' => 'https://example.org/feed', 'is_active' => false]);
        $this->assertSame(0, $collector->collect($id)['job_id']);
        DB::table('information_sources')->where('id', $id)->update(['is_active' => true]);
        $fixture = [];
        foreach (['', 'Manila', 'Tagum, Davao del Norte', 'Samal, Bataan', 'Samal, Davao del Norte'] as $index => $address) {
            $fixture[] = ['name' => 'Scope Cafe '.$index, 'address' => $address, 'type' => 'Cafe'];
        }
        $result = $collector->collect($id, json_encode($fixture), 'application/json');
        $this->assertSame(1, $result['extracted']);
        $this->assertSame(1, DB::table('destinations')->where('official_name', 'like', 'Scope Cafe %')->count());
        $this->assertDatabaseHas('destinations', [
            'official_name' => 'Scope Cafe 4',
            'publication_status' => 'draft',
            'city_id' => DB::table('cities')->where('slug', 'samal-island')->value('id'),
        ]);
    }

    public function test_json_ld_collection_stages_new_destination_as_draft_and_never_auto_publishes(): void
    {
        $sourceId = DB::table('information_sources')->insertGetId([
            'name' => 'DOT Davao Tourism Feed',
            'source_type' => 'official_tourism',
            'base_url' => 'https://tourism.gov.ph/davao-feed',
            'reliability_tier' => 'authoritative',
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $htmlFixture = <<<'HTML'
<!DOCTYPE html>
<html>
<head>
<script type="application/ld+json">
{
  "@context": "https://schema.org",
  "@type": "CafeOrCoffeeShop",
  "name": "Malagos Cacao House",
  "description": "Single-estate cacao drinks and Davao pastries.",
  "telephone": "+63 82 221 0000",
  "url": "https://tourism.gov.ph/places/malagos-cacao-house",
  "address": {
    "streetAddress": "Calinan-Baguio Road",
    "addressLocality": "Davao City",
    "addressRegion": "Davao Region"
  },
  "geo": { "latitude": 7.1852, "longitude": 125.4321 }
}
</script>
</head>
<body></body>
</html>
HTML;

        $collector = app(SourceCollectionService::class);
        $result = $collector->collect($sourceId, $htmlFixture, 'text/html');

        $this->assertSame('completed', $result['status']);
        $this->assertSame(1, $result['discovered']);
        $this->assertSame(1, $result['extracted']);

        $created = Destination::where('official_name', 'Malagos Cacao House')->firstOrFail();
        $this->assertSame('draft', $created->publication_status);
        $this->assertFalse($created->is_sample_data);
        $this->assertDatabaseHas('source_observations', ['destination_id' => $created->id]);

        $this->assertSame(7.1852, (float) $created->latitude);
        $collector->collect($sourceId, str_replace(['Malagos Cacao House', '125.4321'], ['Invalid Pin Cafe', '190'], $htmlFixture), 'text/html');
        $this->assertDatabaseHas('destinations', ['official_name' => 'Invalid Pin Cafe', 'latitude' => null, 'longitude' => null]);

        // Must remain hidden from public routes!
        $this->get("/destinations/{$created->slug}")->assertStatus(404);
    }

    public function test_operator_monitoring_requires_matching_published_evidence_and_cannot_add_listings(): void
    {
        $this->makeAdmin();
        $dest = Destination::where('slug', 'kapewenos-roastery-demo')->firstOrFail();
        $dest->update(['official_website_url' => 'https://example.org']);
        $source = DB::table('information_sources')->insertGetId([
            'name' => 'Operator', 'source_type' => 'official_website',
            'base_url' => 'https://www.example.org/', 'is_active' => true,
        ]);
        $collect = fn (array $item) => app(SourceCollectionService::class)->collect(
            $source, json_encode([$item], JSON_THROW_ON_ERROR), 'application/json', existingOnly: true
        );
        $row = ['name' => $dest->official_name, 'url' => 'https://example.org', 'description' => 'Operator update'];
        $this->assertSame('failed', $collect(['name' => 'Unknown', 'city' => 'Davao City'] + $row)['status']);
        $this->assertSame('failed', $collect(['url' => 'https://other.example.org'] + $row)['status']);
        $this->assertDatabaseMissing('destinations', ['official_name' => 'Unknown']);
        $this->assertSame(1, $collect($row)['proposed_updates']);
        $this->assertDatabaseHas('proposed_updates', ['destination_id' => $dest->id, 'status' => 'pending']);
        $this->assertSame(0, $collect($row)['proposed_updates']);
        $dest->update(['publication_status' => 'draft']);
        $this->assertSame('failed', $collect($row)['status']);
    }

    public function test_collection_creates_proposed_update_instead_of_overwriting_published_record(): void
    {
        $admin = $this->makeAdmin();
        $dest = Destination::where('slug', 'kapewenos-roastery-demo')->firstOrFail();
        $originalSummary = $dest->summary;

        $sourceId = DB::table('information_sources')->insertGetId([
            'name' => 'Official Update Feed',
            'source_type' => 'official_website',
            'base_url' => 'https://example.org/feed.json',
            'reliability_tier' => 'high',
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $jsonFixture = json_encode([[
            'name' => $dest->official_name,
            'description' => 'Updated roastery summary from official site.',
            'telephone' => '+63 82 555 0199',
        ]]);

        $collector = app(SourceCollectionService::class);
        $result = $collector->collect($sourceId, $jsonFixture, 'application/json', $admin->id);

        $this->assertSame(2, $result['proposed_updates']);
        $retry = $collector->collect($sourceId, $jsonFixture, 'application/json', $admin->id);
        $this->assertSame('completed', $retry['status']);
        $this->assertSame(0, $retry['proposed_updates']);
        $this->assertSame(2, DB::table('proposed_updates')->where('destination_id', $dest->id)->where('status', 'pending')->count());
        $dest->refresh();
        // Original value MUST NOT be silently overwritten!
        $this->assertSame($originalSummary, $dest->summary);

        $this->actingAs($admin)->get('/admin/updates')->assertOk()->assertSee($dest->official_name);
        $update = DB::table('proposed_updates')
            ->where('destination_id', $dest->id)
            ->where('field_name', 'summary')
            ->firstOrFail();

        $path = "/admin/updates/{$update->id}/resolve";
        $verifiedAt = $dest->getRawOriginal('last_verified_at');
        $dest->update(['summary' => 'Newer editorial review']);
        $this->post($path, ['decision' => 'approve'])->assertStatus(409);
        $this->assertSame('Newer editorial review', $dest->refresh()->summary);
        $dest->update(['summary' => $originalSummary]);
        $this->post($path, [
            'decision' => 'approve',
        ])->assertRedirect();

        $dest->refresh();
        $this->assertSame('Updated roastery summary from official site.', $dest->summary);
        $this->assertSame($verifiedAt, $dest->getRawOriginal('last_verified_at'));
        $this->post($path, ['decision' => 'reject'])->assertStatus(409);
        $this->assertDatabaseHas('proposed_updates', ['id' => $update->id, 'status' => 'approved']);
        $pending = DB::table('proposed_updates')->where('destination_id', $dest->id)->where('status', 'pending')->firstOrFail();
        foreach (['official_website_url' => 'file:///local', 'address_line' => 'Cebu City', 'contact_phone' => str_repeat('0', 65), 'publication_status' => 'published'] as $field => $value) {
            DB::table('proposed_updates')->where('id', $pending->id)->update(['field_name' => $field, 'proposed_value' => $value]);
            $this->post("/admin/updates/{$pending->id}/resolve", ['decision' => 'approve'])->assertStatus(422);
        }
        $this->post("/admin/updates/{$pending->id}/resolve", ['decision' => 'reject'])->assertRedirect();
        $this->assertDatabaseHas('audit_logs', ['action' => 'proposed_update.approve', 'entity_id' => $dest->id]);
    }

    public function test_production_requires_enrollment_before_review_and_prevents_disabling_mfa(): void
    {
        $admin = $this->makeAdmin();
        $this->app['env'] = 'production';
        $this->actingAs($admin)->get('/admin/queue')->assertRedirect('/admin/security');
        $this->get('/admin/security')->assertOk()->assertSee('Enable MFA');
        $admin->forceFill(['mfa_enabled' => true])->save();
        $this->get('/admin/queue')->assertRedirect('/admin/mfa-challenge');
        $this->withSession(['admin_mfa_verified' => true])->get('/admin/security')->assertOk()->assertDontSee('Disable MFA');
        $this->post('/admin/security/disable', ['_token' => csrf_token()])->assertForbidden();
        $this->assertTrue($admin->refresh()->mfa_enabled);
    }

    public function test_admin_totp_mfa_enrollment_encrypts_secret_and_issues_recovery_codes(): void
    {
        $admin = $this->makeAdmin();
        $totp = app(TotpMfaService::class);

        $this->actingAs($admin)->get('/admin/security')->assertStatus(200);
        $pendingSecret = session('admin_mfa_pending_secret');
        $this->assertNotEmpty($pendingSecret);

        $validCode = $totp->codeAt($pendingSecret, time());
        $response = $this->actingAs($admin)->post('/admin/security/enable', ['code' => $validCode]);
        $response->assertRedirect();
        $response->assertSessionHas('recovery_codes');

        $recoveryCodes = session('recovery_codes');
        $this->assertIsArray($recoveryCodes);
        $this->assertNotEmpty($recoveryCodes);
        $plainRecovery = $recoveryCodes[0];

        $admin->refresh();
        $this->assertTrue($admin->mfa_enabled);
        $this->assertNotSame($pendingSecret, $admin->totp_secret); // encrypted at rest!
        $this->assertSame($pendingSecret, $totp->decryptSecret($admin->totp_secret));
        $this->assertCount(8, $admin->mfa_recovery_codes);
        $this->assertDatabaseHas('audit_logs', ['action' => 'admin.mfa_enabled', 'entity_id' => $admin->id]);

        // Clear MFA session flag — must be redirected to /admin/mfa-challenge (cannot bypass!)
        $this->actingAs($admin)
            ->withSession(['admin_mfa_verified' => false])
            ->get('/admin')
            ->assertRedirect(route('admin.mfa.challenge'));

        // Recovery code works ONCE and is rejected on replay
        $secondRequest = $admin->fresh();
        $this->assertNotNull($secondRequest);
        $this->actingAs($admin)
            ->withSession(['admin_mfa_verified' => false])
            ->post('/admin/mfa-challenge', ['code' => $plainRecovery])
            ->assertRedirect(route('admin.overview'));

        $this->actingAs($secondRequest)
            ->withSession(['admin_mfa_verified' => false])
            ->post('/admin/mfa-challenge', ['code' => $plainRecovery])
            ->assertSessionHasErrors('code')
            ->assertSessionHas('admin_mfa_verified', false);
        $this->assertCount(7, $admin->refresh()->mfa_recovery_codes);
    }

    public function test_password_reset_pages_render_for_guests(): void
    {
        $this->get('/forgot-password')->assertStatus(200)->assertSee('Forgot your password?');
        $this->get('/reset-password/test-token?email=user@example.com')->assertStatus(200)->assertSee('Set a new password');
    }

    public function test_demo_seeder_is_guarded_in_production_environment(): void
    {
        $seederContent = file_get_contents(database_path('seeders/DatabaseSeeder.php'));
        $this->assertStringContainsString("environment('production')", (string) $seederContent);
    }

    public function test_extractor_ignores_generic_website_schema_types(): void
    {
        $html = <<<'HTML'
<!DOCTYPE html>
<html><head>
<script type="application/ld+json">
{"@context":"https://schema.org","@graph":[
  {"@type":"WebSite","name":"Davao Tourism Portal","url":"https://tourism.davaocity.gov.ph/"},
  {"@type":"CollectionPage","name":"Tourism Home","url":"https://tourism.davaocity.gov.ph/"},
  {"@type":"Organization","name":"City Tourism Office"},
  {"@type":"Restaurant","name":"Sample Verified Bistro","address":{"addressLocality":"Davao City"}}
]}
</script>
</head><body></body></html>
HTML;

        $records = app(SourceCollectionService::class)->extractRecords($html, 'text/html', 'https://tourism.davaocity.gov.ph/');
        $this->assertCount(1, $records);
        $this->assertSame('Sample Verified Bistro', $records[0]['name']);
    }
}
