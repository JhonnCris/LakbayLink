<?php

namespace Tests\Feature;

use App\Domains\Destinations\Models\Destination;
use App\Domains\Shared\Security\SafeUrlValidator;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\VerifiedRealCatalogSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class AdminVerificationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_import_preview_cannot_publish_or_overwrite_catalog_entries(): void
    {
        $row = ['name' => 'Private intake', 'category' => 'cafes', 'address' => 'Davao City',
            'sources' => ['https://example.org/place'], 'publication_recommendation' => 'publish',
            'evidence_level' => 'verified', 'existing_destination_id' => 1];
        $upload = fn ($record) => ['dataset' => UploadedFile::fake()->createWithContent('places.json',
            json_encode(['schema_version' => '2.0', 'campaign_id' => 'R-initial', 'records' => [$record]]))];
        $url = route('admin.research.preview');
        $this->actingAs(User::factory()->create())->post($url, $upload($row))->assertForbidden();
        $this->actingAs($this->makeAdmin());
        $this->post($url, $upload(['address' => 'Manila'] + $row))->assertSessionHasErrors('dataset');
        $this->post($url, $upload(['sources' => ['http://127.0.0.1/']] + $row))->assertSessionHasErrors('dataset');
        $preview = $this->post($url, $upload($row))->assertOk()->assertSee('Projected drafts 1');
        $this->assertDatabaseMissing('destinations', ['official_name' => $row['name']]);
        $confirm = ['token' => $preview->viewData('token'), 'confirm' => 'on'];
        $this->post(route('admin.research.confirm'), ['token' => 'bad'] + $confirm)->assertConflict();
        $this->post(route('admin.research.confirm'), $confirm)->assertRedirect(route('admin.research'));
        $this->assertDatabaseHas('destinations', ['official_name' => $row['name'], 'publication_status' => 'draft', 'verification_status' => 'unverified']);
        $this->assertDatabaseHas('audit_logs', ['action' => 'research.imported']);
        $this->post(route('admin.research.confirm'), $confirm)->assertConflict();
        $this->post($url, $upload($row))->assertSee('Existing matches 1')->assertDontSee('Create new drafts');
    }

    public function test_photography_decisions_require_rights_and_do_not_publish_media(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user)->get(route('admin.photos'))->assertForbidden();
        DB::table('role_user')->insert(['role_id' => DB::table('roles')->where('name', 'verifier')->value('id'), 'user_id' => $user->id, 'assigned_at' => now()]);
        $count = DB::table('destination_media')->count();
        $photos = $this->get(route('admin.photos'))->assertOk()->viewData('photos');
        $key = array_key_first($photos);
        $url = route('admin.photos.review', $key);
        $data = ['decision' => 'approve', 'revision' => 0, 'reason' => 'Review fixture'];
        $this->post($url, $data)->assertSessionHasErrors('rights');
        $this->post($url, $data + ['rights' => 1])->assertRedirect(route('admin.photos'));
        $this->assertDatabaseHas('audit_logs', ['actor_role' => 'verifier', 'action' => 'photography.approve', 'entity_type' => $key]);
        $this->get(route('admin.photos'))->assertSee('Review fixture');
        $data['decision'] = 'reject';
        $this->post($url, $data)->assertConflict();
        $data['revision'] = DB::table('audit_logs')->where('entity_type', $key)->max('id');
        $this->post($url, $data)->assertRedirect(route('admin.photos'));
        $this->assertDatabaseHas('audit_logs', ['action' => 'photography.reject', 'entity_type' => $key]);
        $this->assertDatabaseCount('destination_media', $count);
    }

    private function makeAdmin(): User
    {
        $admin = User::factory()->create();
        $roleId = DB::table('roles')->where('name', 'admin')->value('id');
        DB::table('role_user')->insert(['role_id' => $roleId, 'user_id' => $admin->id, 'assigned_at' => now()]);

        return $admin;
    }

    public function test_provisioning_assigns_verified_roles_without_replacing_accounts(): void
    {
        $password = bin2hex(random_bytes(16));
        $email = 'reviewer@example.test';
        $prompt = 'Enter a strong administrator password (min 12 chars)';
        $this->artisan('lakbay:create-admin', ['email' => $email])
            ->expectsQuestion($prompt, $password)->assertSuccessful();
        $user = User::where('email', $email)->firstOrFail();
        $this->assertTrue($user->hasVerifiedEmail());
        $this->assertTrue(password_verify($password, $user->password));
        $this->assertDatabaseHas('role_user', ['user_id' => $user->id, 'role_id' => DB::table('roles')->where('name', 'admin')->value('id')]);
        $this->artisan('lakbay:create-admin', ['email' => strtoupper($email)])
            ->expectsQuestion($prompt, bin2hex(random_bytes(16)))->assertFailed();
        $this->artisan('lakbay:create-local-traveler', ['email' => $email])
            ->expectsQuestion('Enter password for local traveler (leave blank to generate a random local password)', '')
            ->assertFailed();
        $this->assertTrue(password_verify($password, $user->refresh()->password));
        $this->assertSame(1, DB::table('role_user')->where('user_id', $user->id)->count());
    }

    public function test_traveler_command_rejects_remote_database_urls(): void
    {
        config(['database.connections.'.config('database.default').'.url' => 'postgresql://remote.example.test/catalog']);
        $this->artisan('lakbay:create-local-traveler')->assertFailed();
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
        $v = new SafeUrlValidator;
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

    public function test_draft_editor_enforces_review_scope_and_preserves_the_route(): void
    {
        $url = '/admin/catalog/draft';
        $data = [
            'official_name' => 'Fixture Coffee North', 'address_line' => 'Lanang, Davao City',
            'primary_category_id' => DB::table('destination_categories')->where('slug', 'cafes')->value('id'),
            'evidence' => 'Fixture source awaiting confirmation', 'publication_status' => 'published',
        ];
        $this->actingAs(User::factory()->create())->post($url, $data)->assertForbidden();
        $this->actingAs($this->makeAdmin())->get($url)->assertOk();
        $this->post($url, [...$data, 'address_line' => 'Outside the catalog'])->assertSessionHasErrors('address_line');
        $this->post($url, $data)->assertRedirect();
        $place = Destination::where('official_name', $data['official_name'])->sole();
        $this->assertSame('draft', $place->publication_status);
        $this->get('/destinations/'.$place->slug)->assertNotFound();
        $this->post($url, $data)->assertSessionHasErrors('official_name');
        $edit = $url.'/'.$place->id;
        $version = $this->get($edit)->assertOk()->viewData('version');
        $updated = [...$data, 'version' => $version, 'summary' => 'New fixture summary'];
        $this->post($edit, $updated)->assertSessionHas('status', 'Draft saved for review.');
        $this->post($edit, $updated)->assertStatus(409);
        $this->assertDatabaseHas('destinations', ['slug' => $place->slug, 'summary' => $updated['summary']]);
        $this->assertDatabaseHas('audit_logs', ['action' => 'draft.updated', 'entity_id' => $place->id]);
        $this->assertDatabaseHas('verification_records', ['destination_id' => $place->id, 'status' => 'needs_update']);
        $place->update(['publication_status' => 'published']);
        $this->post($edit, $updated)->assertStatus(409);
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

        $path = "/admin/destinations/{$draft->id}/publication";
        $this->post($path, ['to_status' => 'published'])->assertSessionHasErrors(['verified', 'reason']);
        $approval = [
            'to_status' => 'published',
            'verified' => true,
            'reason' => 'Verified details',
        ];
        $draft->update(['verification_status' => 'disputed']);
        $this->post($path, $approval)->assertSessionHasErrors('reason');
        $draft->update(['verification_status' => 'unverified', 'operating_status' => 'permanently_closed']);
        $this->post($path, $approval)->assertSessionHasErrors('reason');
        $draft->update(['operating_status' => 'unconfirmed']);
        $match = DB::table('duplicate_candidates')->insertGetId([
            'destination_a_id' => $draft->id, 'destination_b_id' => Destination::where('slug', 'kapewenos-roastery-demo')->firstOrFail()->id,
            'similarity_reason' => 'Review required', 'status' => 'pending',
        ]);
        $this->post($path, $approval)->assertSessionHasErrors('reason');
        $this->assertSame('draft', $draft->refresh()->publication_status);
        DB::table('duplicate_candidates')->where('id', $match)->update(['status' => 'separate']);
        $this->post($path, $approval)->assertRedirect();
        $this->assertSame('open', $draft->refresh()->operating_status);
        $this->assertDatabaseHas('verification_records', ['destination_id' => $draft->id, 'reviewer_id' => $admin->id, 'evidence_notes' => 'Verified details']);
        $this->post($path, $approval)->assertSessionHasErrors('reason');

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
        $cityId = DB::table('cities')->where('slug', 'davao-city')->value('id');
        $catId = DB::table('destination_categories')->where('slug', 'nature')->value('id');
        $hotelCatId = DB::table('destination_categories')->where('slug', 'hotels')->value('id');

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

        $this->seed(VerifiedRealCatalogSeeder::class);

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

    public function test_import_research_batch_command_is_idempotent_and_respects_evidence_rules(): void
    {
        $davaoId = DB::table('cities')->where('slug', 'davao-city')->value('id');
        $samalId = DB::table('cities')->where('slug', 'samal-island')->value('id');
        $hotelCatId = DB::table('destination_categories')->where('slug', 'hotels')->value('id');
        $beachCatId = DB::table('destination_categories')->where('slug', 'beaches')->value('id');
        $natureCatId = DB::table('destination_categories')->where('slug', 'nature')->value('id');
        $cultureCatId = DB::table('destination_categories')->where('slug', 'culture')->value('id');

        foreach ([
            ["Chema's by the Sea", $samalId, $beachCatId, 'Brgy. Limao, Samal'],
            ['Club Samal Resorts', $samalId, $beachCatId, 'Caliclic, Babak, Samal'],
            ['Cavanico Il Mare Resort', $samalId, $beachCatId, 'Brgy. Camudmud, Samal'],
            ['Acacia Hotel Davao', $davaoId, $hotelCatId, 'J.P. Laurel Ave., Lanang, Davao City'],
            ['Microtel by Wyndham Davao', $davaoId, $hotelCatId, 'Damosa Gateway, Lanang, Davao City'],
            ['The Apo View Hotel', $davaoId, $hotelCatId, '150 J. Camus Street, Poblacion District, Davao City'],
            ['Gap Farming Resort', $davaoId, $natureCatId, 'Diversion Road, Ma-a, Davao City'],
            ['Japanese Tunnel Davao', $davaoId, $cultureCatId, 'Matina Crossing, Davao City'],
        ] as [$name, $cityId, $catId, $addr]) {
            Destination::create([
                'city_id' => $cityId,
                'primary_category_id' => $catId,
                'official_name' => $name,
                'slug' => Str::slug($name).'-test',
                'address_line' => $addr,
                'publication_status' => 'draft',
                'verification_status' => 'unverified',
                'is_sample_data' => false,
            ]);
        }

        $this->artisan('lakbay:import-research', ['file' => 'research/lakbaylink_research_batch01.json'])
            ->assertExitCode(0);

        // Run a second time to verify idempotency (no duplicates)
        $this->artisan('lakbay:import-research', ['file' => 'research/lakbaylink_research_batch01.json'])
            ->assertExitCode(0);

        $this->assertSame(8, Destination::where('is_sample_data', false)->count());

        $clubSamal = Destination::where('official_name', 'Club Samal Resorts')->firstOrFail();
        $this->assertSame('published', $clubSamal->publication_status);
        $this->assertSame('info@clubsamalresorts.com', $clubSamal->contact_email);
        $this->assertSame(1, $clubSamal->prices()->count());

        // Preserves fuller existing address & does not assert pool or unlabelled prices for Apo View
        $apoView = Destination::where('official_name', 'The Apo View Hotel')->firstOrFail();
        $this->assertSame('published', $apoView->publication_status);
        $this->assertSame('150 J. Camus Street, Poblacion District, Davao City', $apoView->address_line);
        $this->assertSame(0, $apoView->prices()->count());
        $this->assertFalse($apoView->amenities()->where('slug', 'pool')->exists());

        // Directory-only / unconfirmed records remain draft
        foreach (['Cavanico Il Mare Resort', 'Gap Farming Resort', 'Japanese Tunnel Davao'] as $draftName) {
            $draft = Destination::where('official_name', $draftName)->firstOrFail();
            $this->assertSame('draft', $draft->publication_status);
            $this->assertSame('unverified', $draft->verification_status);
        }

        // Gap Farming Resort still received its published hours & phone
        $gap = Destination::where('official_name', 'Gap Farming Resort')->firstOrFail();
        $this->assertSame('+63823053650', $gap->contact_phone);
        $this->assertSame(7, $gap->operatingHours()->count());

        // Public Explore & detail visibility check
        $this->get('/explore?q=Club+Samal')->assertOk()->assertSee('Club Samal Resorts');
        $this->get('/destinations/cavanico-il-mare-resort-test')->assertStatus(404);
    }

    public function test_import_research_batch02_handles_branches_relocation_and_withholds_secondary_sources(): void
    {
        $davaoId = DB::table('cities')->where('slug', 'davao-city')->value('id');
        $samalId = DB::table('cities')->where('slug', 'samal-island')->value('id');
        $cafeCatId = DB::table('destination_categories')->where('slug', 'cafes')->value('id');
        $diningCatId = DB::table('destination_categories')->where('slug', 'dining')->value('id');
        $hotelCatId = DB::table('destination_categories')->where('slug', 'hotels')->value('id');
        $beachCatId = DB::table('destination_categories')->where('slug', 'beaches')->value('id');

        foreach ([
            ['Paramount Coffee (Mabini)', $davaoId, $cafeCatId, 'Block 6, Lot 14 Mabini St.'],
            ['FROG Kaffee & Roastery', $davaoId, $cafeCatId, 'Prime Square Compound, F. Torres Street'],
            ['Yellow Fin Seafood Restaurant (Ecoland)', $davaoId, $diningCatId, 'Sandawa Plaza, Ecoland'],
            ["Dencia's Restaurant", $davaoId, $diningCatId, 'General Luna Street'],
            ['Grand Regal Hotel Davao', $davaoId, $hotelCatId, 'Km. 7, J.P. Laurel Avenue, Lanang'],
            ['New Davao Famous Restaurant', $davaoId, $diningCatId, '401 Ramon Magsaysay Avenue'],
            ['Dolores Seaside Samal', $samalId, $beachCatId, 'Barangay San Remigio, Kaputian'],
        ] as [$name, $cityId, $catId, $addr]) {
            Destination::create([
                'city_id' => $cityId,
                'primary_category_id' => $catId,
                'official_name' => $name,
                'slug' => Str::slug($name).'-b2',
                'address_line' => $addr,
                'publication_status' => 'draft',
                'verification_status' => 'unverified',
                'is_sample_data' => false,
            ]);
        }

        $this->artisan('lakbay:import-research', ['file' => 'research/lakbaylink_research_batch02.json'])->assertExitCode(0);
        $this->artisan('lakbay:import-research', ['file' => 'research/lakbaylink_research_batch02.json'])->assertExitCode(0);

        // 7 existing + 4 new Paramount branches = 11 (zero duplicates)
        $this->assertSame(11, Destination::where('is_sample_data', false)->count());

        // All 5 Paramount branches published with array phone handled cleanly
        $this->assertSame(5, Destination::where('is_sample_data', false)->where('official_name', 'like', 'Paramount Coffee%')->where('publication_status', 'published')->count());
        $mabini = Destination::where('official_name', 'Paramount Coffee (Mabini)')->firstOrFail();
        $this->assertSame('+639338649710', $mabini->contact_phone);
        $this->assertSame(0, $mabini->operatingHours()->count());

        // FROG relocated to Ma-a and withheld in draft pending visitor-access/category review
        $frog = Destination::where('official_name', 'FROG Kaffee & Roastery')->firstOrFail();
        $this->assertSame('Block 8 Laquista Compound, Jail Road, Ma-a, Davao City, Philippines', $frog->address_line);
        $this->assertSame('draft', $frog->publication_status);

        // Secondary/directory/unconfirmed records remain draft
        foreach (['Yellow Fin Seafood Restaurant (Ecoland)', "Dencia's Restaurant", 'Grand Regal Hotel Davao', 'New Davao Famous Restaurant', 'Dolores Seaside Samal'] as $draftName) {
            $this->assertSame('draft', Destination::where('official_name', $draftName)->firstOrFail()->publication_status);
        }
    }

    public function test_import_research_batch03_handles_caveats_holds_relocation_and_national_museum_enrichment(): void
    {
        $davaoId = DB::table('cities')->where('slug', 'davao-city')->value('id');
        $samalId = DB::table('cities')->where('slug', 'samal-island')->value('id');
        $natureCatId = DB::table('destination_categories')->where('slug', 'nature')->value('id');
        $beachCatId = DB::table('destination_categories')->where('slug', 'beaches')->value('id');
        $cultureCatId = DB::table('destination_categories')->where('slug', 'culture')->value('id');

        Destination::create([
            'city_id' => $samalId,
            'primary_category_id' => $natureCatId,
            'official_name' => 'Mount Puting Bato',
            'slug' => 'mount-puting-bato-b3',
            'address_line' => 'Guilon, Samal',
            'publication_status' => 'draft',
            'verification_status' => 'unverified',
            'is_sample_data' => false,
        ]);
        Destination::create([
            'city_id' => $samalId,
            'primary_category_id' => $beachCatId,
            'official_name' => 'Sanipaan Shoal (Vanishing Island)',
            'slug' => 'sanipaan-shoal-b3',
            'address_line' => 'Off Brgy. Tambo, Samal',
            'publication_status' => 'draft',
            'verification_status' => 'unverified',
            'is_sample_data' => false,
        ]);
        Destination::create([
            'city_id' => $samalId,
            'primary_category_id' => $beachCatId,
            'official_name' => 'Maxima Aqua Fun',
            'slug' => 'maxima-aqua-fun-b3',
            'address_line' => 'Peñaplata, Samal',
            'publication_status' => 'draft',
            'verification_status' => 'unverified',
            'is_sample_data' => false,
        ]);
        Destination::create([
            'city_id' => $davaoId,
            'primary_category_id' => $cultureCatId,
            'official_name' => 'Davao Museum of History and Ethnography',
            'slug' => 'davao-museum-history-b3',
            'address_line' => 'Insular Village 1, Lanang, Davao City',
            'publication_status' => 'draft',
            'verification_status' => 'unverified',
            'is_sample_data' => false,
        ]);
        Destination::create([
            'city_id' => $davaoId,
            'primary_category_id' => $cultureCatId,
            'official_name' => 'National Museum of the Philippines – Davao & Museo Dabawenyo',
            'slug' => 'national-museum-davao-b3',
            'address_line' => "People's Park Compound, J. Palma Gil Street, Davao City",
            'publication_status' => 'published',
            'verification_status' => 'verified',
            'is_sample_data' => false,
        ]);

        $this->artisan('lakbay:import-research', ['file' => 'research/lakbaylink_research_batch03.json'])->assertExitCode(0);
        $this->artisan('lakbay:import-research', ['file' => 'research/lakbaylink_research_batch03.json'])->assertExitCode(0);

        // 5 existing + 1 new Giant Clam Sanctuary = 6 (zero duplicates)
        $this->assertSame(6, Destination::where('is_sample_data', false)->count());

        $this->assertSame('published', Destination::where('official_name', 'Mount Puting Bato')->firstOrFail()->publication_status);
        $this->assertSame('published', Destination::where('official_name', 'Sanipaan Shoal (Vanishing Island)')->firstOrFail()->publication_status);
        $this->assertSame('published', Destination::where('official_name', 'Giant Clam Sanctuary')->firstOrFail()->publication_status);

        // Maxima Aqua Fun held in draft (not permanently archived)
        $maxima = Destination::where('official_name', 'Maxima Aqua Fun')->firstOrFail();
        $this->assertSame('draft', $maxima->publication_status);
        $this->assertNotSame('archived', $maxima->publication_status);

        // Davao Museum relocated to AdDU Jacinto campus and kept in draft
        $museum = Destination::where('official_name', 'Davao Museum of History and Ethnography')->firstOrFail();
        $this->assertSame('draft', $museum->publication_status);
        $this->assertStringContainsString('Ateneo de Davao University', (string) $museum->address_line);

        // National Museum enriched with contact details & remains published
        $nmp = Destination::where('official_name', 'National Museum of the Philippines – Davao & Museo Dabawenyo')->firstOrFail();
        $this->assertSame('published', $nmp->publication_status);
        $this->assertSame('+639985579370', $nmp->contact_phone);
        $this->assertSame('davao@nationalmuseum.gov.ph', $nmp->contact_email);

        // Public Explore shows newly published Giant Clam Sanctuary & hides held drafts
        $this->get('/explore?q=Giant+Clam')->assertOk()->assertSee('Giant Clam Sanctuary');
        $this->get('/destinations/maxima-aqua-fun-b3')->assertStatus(404);
        $this->get('/destinations/davao-museum-history-b3')->assertStatus(404);
    }

    public function test_import_research_batch04_reconciles_branches_addresses_and_split_hours(): void
    {
        $davaoId = DB::table('cities')->where('slug', 'davao-city')->value('id');
        $diningCatId = DB::table('destination_categories')->where('slug', 'dining')->value('id');
        $cafeCatId = DB::table('destination_categories')->where('slug', 'cafes')->value('id');

        Destination::create([
            'city_id' => $davaoId,
            'primary_category_id' => $diningCatId,
            'official_name' => 'The Fat Cow',
            'slug' => 'the-fat-cow-b4',
            'address_line' => 'V. Mapa Street, Poblacion District, Davao City',
            'publication_status' => 'draft',
            'verification_status' => 'unverified',
            'is_sample_data' => false,
        ]);
        Destination::create([
            'city_id' => $davaoId,
            'primary_category_id' => $cafeCatId,
            'official_name' => 'Kapeweñoz',
            'slug' => 'kapewenoz-b4',
            'address_line' => '4th Street, Davao City',
            'publication_status' => 'draft',
            'verification_status' => 'unverified',
            'is_sample_data' => false,
        ]);
        Destination::create([
            'city_id' => $davaoId,
            'primary_category_id' => $diningCatId,
            'official_name' => 'Barrio Bistro (Obrero)',
            'slug' => 'barrio-bistro-b4',
            'address_line' => 'Kastilyo Obrero, 45 Lacson St., Poblacion District, Davao City',
            'publication_status' => 'draft',
            'verification_status' => 'unverified',
            'is_sample_data' => false,
        ]);
        Destination::create([
            'city_id' => $davaoId,
            'primary_category_id' => $diningCatId,
            'official_name' => 'Ahfat Seafood Plaza (DGT)',
            'slug' => 'ahfat-dgt-b4',
            'address_line' => 'Davao Global Township (DGT) City Center, Matina, Davao City',
            'publication_status' => 'draft',
            'verification_status' => 'unverified',
            'is_sample_data' => false,
        ]);

        $this->artisan('lakbay:import-research', ['file' => 'research/lakbaylink_research_batch04.json'])->assertExitCode(0);
        $this->artisan('lakbay:import-research', ['file' => 'research/lakbaylink_research_batch04.json'])->assertExitCode(0);

        // 4 existing + 3 new (Asian Cow, Ta-Cow, Kapeweñoz Dacudao) = 7 (zero duplicates)
        $this->assertSame(7, Destination::where('is_sample_data', false)->count());
        $this->assertSame(7, Destination::where('is_sample_data', false)->where('publication_status', 'published')->count());

        $fatCow = Destination::where('official_name', 'The Fat Cow')->firstOrFail();
        $this->assertStringContainsString('Don Pepito Building', (string) $fatCow->address_line);
        $this->assertSame('+63 917 888 8312', $fatCow->contact_phone);
        $this->assertSame(7, $fatCow->operatingHours()->count());

        $taCow = Destination::where('official_name', 'Ta-Cow')->firstOrFail();
        $this->assertSame(7, $taCow->operatingHours()->count());
        $this->assertStringContainsString('06:00-10:30 breakfast', (string) $taCow->operatingHours()->first()?->notes);

        // Generic Kapeweñoz reconciled into Kapeweñoz V. Mapa; Dacudao distinct; hours kept unconfirmed
        $this->assertNull(Destination::where('official_name', 'Kapeweñoz')->first());
        $vMapa = Destination::where('official_name', 'Kapeweñoz V. Mapa')->firstOrFail();
        $this->assertSame(0, $vMapa->operatingHours()->count());
        $this->assertNotNull(Destination::where('official_name', 'Kapeweñoz Dacudao')->first());

        // Barrio Bistro keeps street only without disputed number 45
        $barrio = Destination::where('official_name', 'Barrio Bistro (Obrero)')->firstOrFail();
        $this->assertSame('Lacson Street, Barrio Obrero, Davao City, Philippines', $barrio->address_line);
        $this->assertSame(0, $barrio->operatingHours()->count());

        // Ahfat DGT has no old phone imported
        $ahfat = Destination::where('official_name', 'Ahfat Seafood Plaza (DGT)')->firstOrFail();
        $this->assertNull($ahfat->contact_phone);

        $this->get('/explore?q=Asian+Cow')->assertOk()->assertSee('Asian Cow');
    }
}
