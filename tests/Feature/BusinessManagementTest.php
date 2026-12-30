<?php

namespace Tests\Feature;

use App\Domains\Business\BusinessAccess;
use App\Domains\Business\ListingWorkflow;
use App\Domains\Destinations\Models\Destination;
use App\Models\User;
use App\Notifications\BusinessDecision;
use App\Notifications\BusinessSubmission;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class BusinessManagementTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        $this->owner = $this->user('business_owner');
        $this->admin = $this->user('admin');
    }

    private function user(string $role): User
    {
        $user = User::factory()->create();
        DB::table('role_user')->insert(['role_id' => DB::table('roles')->where('name', $role)->value('id'), 'user_id' => $user->id, 'assigned_at' => now()]);

        return $user;
    }

    private function image(): UploadedFile
    {
        $chunk = fn ($data) => pack('N', strlen($data) - 4).$data.hash('crc32b', $data, true);

        return UploadedFile::fake()->createWithContent('proof.png', "\x89PNG\r\n\x1a\n".$chunk('IHDR'.pack('NNCCCCC', 2, 1, 8, 2, 0, 0, 0)).$chunk('IDAT'.gzcompress(str_repeat("\0", 7))).$chunk('IEND'));
    }

    private function data(): array
    {
        return ['kind' => 'new', 'official_name' => 'Example tour desk', 'primary_category_id' => DB::table('destination_categories')->where('slug', 'tourism-services')->value('id'),
            'address_line' => 'Lanang, Davao City', 'description' => 'Guided visits', 'services' => 'Day tours', 'social' => 'https://example.org/social', 'contact_email' => 'office@example.org',
            'latitude' => 7.1, 'longitude' => 125.6, 'hours' => [1 => '09:00-17:00', 2 => 'closed'], 'price_min' => 120, 'unit' => DB::table('price_units')->value('id'), 'rate_label' => 'Tour',
            'amenities' => [DB::table('amenities')->value('id')], 'declaration' => 1, 'proof' => $this->image()];
    }

    private function submit(array $data): int
    {
        $this->actingAs($this->owner)->post('/business/submit', $data)->assertSessionHasNoErrors()->assertRedirect('/business');

        return DB::table('business_requests')->max('id');
    }

    private function review(int $id, string $decision = 'approve'): TestResponse
    {
        return $this->actingAs($this->admin)->post('/admin/business/requests/'.$id, ['decision' => $decision, 'feedback' => 'Review fixture', 'confirmed' => 1]);
    }

    private function claim(int $id): array
    {
        return ['kind' => 'claim', 'destination_id' => $id, 'declaration' => 1, 'proof' => $this->image()];
    }

    public function test_enrollment_verification_and_existing_account(): void
    {
        Notification::fake();
        $this->post('/register', ['name' => 'Sample owner', 'adult' => 1, 'business_owner' => 1, 'email' => 'sample@example.org', 'password' => 'ExamplePassword123', 'password_confirmation' => 'ExamplePassword123', 'role' => 'admin'])->assertRedirect('/login');
        $this->assertGuest();
        $this->post('/login', ['email' => 'sample@example.org', 'password' => 'ExamplePassword123'])->assertRedirect('/account');
        $user = User::where('email', 'sample@example.org')->firstOrFail();
        Notification::assertSentTo($user, VerifyEmail::class);
        $this->get('/business')->assertRedirect('/account');
        $this->post('/business/submit', $this->data())->assertRedirect('/account');
        $this->get(URL::temporarySignedRoute('verification.verify', now()->addMinutes(30), ['id' => $user->id, 'hash' => sha1($user->email)]))->assertRedirect();
        $this->get('/business')->assertOk();
        $this->get('/admin/business')->assertForbidden();
        $tourist = $this->user('traveler');
        $this->actingAs($tourist)->get('/business')->assertForbidden();
        $this->post('/business/join')->assertRedirect('/business');
        $this->assertTrue(BusinessAccess::enrolled($tourist->id));
        $this->post('/business/profile', ['name' => 'Updated', 'business_contact' => 'Contact', 'business_suspended_at' => now()])->assertRedirect();
        $this->assertSame('Updated', $tourist->refresh()->name);
        $this->assertNull($tourist->business_suspended_at);
        $this->assertSame(2, DB::table('role_user')->where('user_id', $tourist->id)->count());
    }

    public function test_rejected_mail_does_not_lose_submissions_or_duplicate_inbox_events(): void
    {
        config(['mail.default' => 'mailjet', 'mail.mailers.mailjet.username' => 'dummy', 'mail.mailers.mailjet.password' => 'dummy']);
        Http::fake(['https://api.mailjet.com/v3.1/send' => Http::response([], 400)]);
        $id = $this->submit($this->data());
        $this->assertDatabaseHas('audit_logs', ['action' => 'mailjet.failed']);
        $this->review($id, 'revise')->assertRedirect();
        $this->actingAs($this->owner);
        foreach (range(1, 2) as $visit) {
            $html = $this->get('/notifications?panel=1')->assertOk()->assertSee('Revision requested')->getContent();
            $this->assertSame(1, substr_count($html, "Business request #$id was submitted"));
        }
        $this->actingAs(User::factory()->create())->get('/notifications?panel=1')->assertDontSee("Business request #$id");
    }

    public function test_new_listing_resubmission_requires_a_fresh_decision_and_preserves_history(): void
    {
        Notification::fake();
        $first = $this->submit($this->data());
        Notification::assertSentTo($this->owner, BusinessSubmission::class);
        Notification::assertSentTo($this->admin, BusinessSubmission::class);
        $this->actingAs($this->admin)->get('/notifications?panel=1')->assertSee("Submission #$first is awaiting review.");
        $this->review($first, 'revise')->assertRedirect();
        $this->actingAs($this->owner)->get('/notifications?panel=1')->assertSee('Revision requested');
        $this->assertDatabaseHas('business_requests', ['id' => $first, 'status' => 'changes_requested', 'proof' => null]);
        $this->actingAs($this->owner)->get('/business/listing?retry='.$first)->assertOk()->assertSee('Example tour desk');
        $second = $this->submit(['description' => 'Guided walking visits'] + $this->data());
        $this->assertNotSame($first, $second);
        $this->assertDatabaseMissing('destinations', ['official_name' => 'Example tour desk']);
        $this->review($second, 'reject')->assertRedirect();
        $this->assertDatabaseHas('business_requests', ['id' => $second, 'status' => 'rejected', 'proof' => null]);
        $this->assertDatabaseMissing('destinations', ['official_name' => 'Example tour desk']);
        $third = $this->submit($this->data());
        $this->review($third)->assertRedirect();
        $this->assertDatabaseHas('business_requests', ['id' => $third, 'status' => 'approved', 'proof' => null]);
        $this->assertSame(1, DB::table('destinations')->where('official_name', 'Example tour desk')->where('publication_status', 'published')->count());
        foreach (['changes_requested', 'rejected', 'approved'] as $status) {
            Notification::assertSentTo($this->owner, BusinessDecision::class, fn ($notice) => $notice->status === $status);
        }
    }

    public function test_full_account_suspension_blocks_pending_listing_approval(): void
    {
        $id = $this->submit($this->data());
        $this->actingAs($this->admin)->post('/admin/accounts/'.$this->owner->id, ['action' => 'suspend', 'reason' => 'Fixture review'])->assertRedirect();
        $this->get('/admin/business')->assertOk()->assertDontSee('value="approve"', false);
        $this->post('/admin/business/requests/'.$id, ['decision' => 'approve', 'feedback' => 'Fixture', 'confirmed' => 1])->assertForbidden();
        $this->assertDatabaseHas('business_requests', ['id' => $id, 'status' => 'pending']);
        $this->assertDatabaseMissing('destinations', ['official_name' => 'Example tour desk']);
    }

    public function test_private_evidence_and_publication_with_verified_data_and_photos(): void
    {
        Notification::fake();
        $this->actingAs($this->owner)->get('/business/listing')->assertOk();
        $id = $this->submit($this->data() + ['photo' => $this->image(), 'rights' => 1, 'caption' => 'Our office', 'publication_status' => 'published', 'user_id' => $this->admin->id]);
        $this->assertDatabaseMissing('destinations', ['official_name' => 'Example tour desk']);
        $this->get('/listing-photos/'.$id)->assertNotFound();
        $encrypted = DB::table('business_requests')->where('id', $id)->value('proof');
        $this->assertNotSame(base64_encode($this->image()->get()), $encrypted);
        $this->assertSame($this->image()->get(), base64_decode(Crypt::decryptString($encrypted)));
        $path = '/admin/business/requests/'.$id.'/proof';
        $this->get($path)->assertForbidden();
        $this->actingAs($this->user('verifier'))->get($path)->assertForbidden();
        $this->actingAs($this->admin)->get('/admin/business?q=Example')->assertOk()->assertSee('Example tour desk');
        $this->get($path)->assertOk()->assertHeader('Content-Type', 'image/png')->assertHeader('Referrer-Policy', 'no-referrer')->assertHeader('Cache-Control', 'no-store, private');
        $this->post('/admin/business/requests/'.$id, ['decision' => 'approve', 'feedback' => 'Unchecked'])->assertSessionHasErrors('confirmed');
        $this->review($id)->assertRedirect();
        $this->review($id)->assertConflict();
        Notification::assertSentToTimes($this->owner, BusinessDecision::class, 1);
        $this->get($path)->assertNotFound();
        $d = Destination::where('official_name', 'Example tour desk')->firstOrFail();
        $this->assertDatabaseHas('business_ownerships', ['destination_id' => $d->id, 'user_id' => $this->owner->id]);
        $this->assertDatabaseHas('destination_prices', ['destination_id' => $d->id, 'amount_min_php' => 120]);
        $this->assertDatabaseHas('operating_hours', ['destination_id' => $d->id, 'day_of_week' => 2, 'is_closed' => true]);
        $this->assertCount(1, $d->amenities);
        $this->actingAs($this->user('verifier'))->post('/admin/destinations/'.$d->id.'/publication', ['to_status' => 'archived'])->assertForbidden();
        $this->get('/listing-photos/'.$id)->assertOk();
        $this->get('/destinations/'.$d->slug)->assertOk()->assertSee('Our office')->assertSee('Day tours');
        $this->actingAs($this->owner)->get('/business')->assertOk()->assertSee('Example tour desk');
        $this->post('/business/submit', $this->data())->assertSessionHasErrors('official_name');
        $next = $this->submit(['official_name' => 'Second tour desk'] + $this->data());
        $this->review($next)->assertRedirect();
        $this->assertSame(2, DB::table('business_ownerships')->where('user_id', $this->owner->id)->count());
    }

    public function test_conflicting_claims_and_owner_only_revisions(): void
    {
        Notification::fake();
        $place = Destination::where('publication_status', 'published')->whereHas('city', fn ($q) => $q->where('slug', 'davao-city'))->firstOrFail();
        $place->forceFill(['is_sample_data' => false, 'verification_status' => 'verified'])->save();
        $first = $this->owner;
        $a = $this->submit($this->claim($place->id));
        $this->owner = $this->user('business_owner');
        $b = $this->submit($this->claim($place->id));
        $this->assertDatabaseHas('business_requests', ['id' => $a, 'status' => 'disputed']);
        $this->review($a)->assertConflict();
        $this->review($b, 'reject')->assertRedirect();
        Notification::assertSentTo($this->owner, BusinessDecision::class, fn ($notice) => $notice->status === 'rejected');
        $this->review($a)->assertRedirect();
        $url = '/business/listing/'.$place->id;
        $this->actingAs($this->owner)->get($url)->assertForbidden();
        $version = $this->actingAs($first)->get($url)->assertOk()->viewData('version');
        $data = ['kind' => 'revision', 'destination_id' => $place->id, 'version' => $version] + $this->data();
        unset($data['proof']);
        $this->actingAs($this->owner)->post('/business/submit', $data)->assertForbidden();
        $this->owner = $first;
        $edit = $this->submit($data);
        $this->assertNotSame('Example tour desk', $place->refresh()->official_name);
        $this->review($edit, 'revise')->assertRedirect();
        Notification::assertSentTo($first, BusinessDecision::class, fn ($notice) => $notice->status === 'changes_requested');
        $this->actingAs($first)->get($url.'?retry='.$edit)->assertSee('Example tour desk');
        $next = $this->submit($data);
        $this->review($next)->assertRedirect();
        $this->assertSame('Example tour desk', $place->refresh()->official_name);
        $this->actingAs($first)->post('/business/submit', $data)->assertConflict();
        $this->actingAs($this->admin)->post('/admin/business/control/account/'.$first->id, ['action' => 'suspend', 'reason' => 'test'])->assertRedirect();
        $this->actingAs($first->refresh())->get('/business')->assertForbidden();
        $this->actingAs($this->admin)->post('/admin/business/control/listing/'.$place->id, ['action' => 'unpublish', 'reason' => 'test', 'revision' => 2])->assertRedirect();
        $this->get('/destinations/'.$place->slug)->assertNotFound();
        $this->post('/admin/business/control/listing/'.$place->id, ['action' => 'revoke', 'reason' => 'test', 'revision' => 3])->assertRedirect();
        $this->assertNull(ListingWorkflow::ownership($place->id)->user_id);
    }

    public function test_disputed_transfer_requires_explicit_decision_and_cancels_old_access(): void
    {
        $this->review($this->submit($this->data()))->assertRedirect();
        $d = Destination::where('official_name', 'Example tour desk')->firstOrFail();
        $former = $this->owner;
        $this->owner = $this->user('business_owner');
        $claim = $this->submit($this->claim($d->id));
        $this->review($claim)->assertConflict();
        $this->post('/admin/business/requests/'.$claim, ['decision' => 'approve', 'confirmed' => 1, 'feedback' => 'Transfer verified', 'transfer' => 1])->assertRedirect();
        $this->actingAs($former)->get('/business/listing/'.$d->id)->assertForbidden();
        $this->assertDatabaseHas('audit_logs', ['action' => 'business.transferred', 'entity_id' => $d->id]);
        $this->actingAs($this->owner)->get('/business/listing/'.$d->id)->assertOk();
        $this->actingAs($this->admin)->post('/admin/business/control/listing/'.$d->id, ['action' => 'suspend', 'revision' => 2, 'reason' => 'Investigate'])->assertRedirect();
        $this->actingAs($this->owner)->get('/business/listing/'.$d->id)->assertForbidden();
        $this->actingAs($this->admin)->post('/admin/business/control/listing/'.$d->id, ['action' => 'restore', 'revision' => 3, 'reason' => 'Resolved'])->assertRedirect();
        $this->actingAs($this->owner)->get('/business/listing/'.$d->id)->assertOk();
    }

    public function test_import_cannot_overwrite_owner_and_account_deletion_preserves_catalog(): void
    {
        $this->review($this->submit($this->data()))->assertRedirect();
        $d = Destination::where('official_name', 'Example tour desk')->firstOrFail();
        $file = base_path('research/'.Str::uuid().'.json');
        file_put_contents($file, json_encode(['schema_version' => '2.0', 'campaign_id' => 'R-initial', 'records' => [[
            'name' => $d->official_name, 'existing_destination_id' => $d->id, 'category' => 'cafes', 'address' => 'Replacement, Davao City',
            'publication_recommendation' => 'update_existing', 'sources' => ['https://example.org/new'], 'description' => 'Unapproved replacement',
        ]]]));
        try {
            $this->artisan('lakbay:import-research', ['file' => $file])->expectsOutputToContain('Owner-managed listing requires manual review')->assertSuccessful();
        } finally {
            unlink($file);
        }
        $this->assertSame('Guided visits', $d->refresh()->description);
        $pending = $this->submit(['official_name' => 'Pending fixture'] + $this->data());
        $this->actingAs($this->owner)->delete('/account', ['password' => 'password'])->assertSessionHasNoErrors()->assertRedirect();
        $this->assertDatabaseHas('business_requests', ['id' => $pending, 'proof' => null, 'user_id' => null, 'status' => 'expired']);
        $this->assertDatabaseHas('business_ownerships', ['destination_id' => $d->id, 'user_id' => null, 'status' => 'revoked']);
        $this->assertDatabaseHas('destinations', ['id' => $d->id, 'publication_status' => 'published']);
    }

    public function test_engagement_counts_only_listing_views_and_unapproved_images_are_private(): void
    {
        $id = $this->submit($this->data() + ['photo' => $this->image(), 'caption' => 'View fixture', 'rights' => 1]);
        $this->review($id)->assertRedirect();
        $d = Destination::where('official_name', 'Example tour desk')->firstOrFail();
        $this->withCookie('ll_analytics', 'accept')->withHeader('User-Agent', 'Mozilla/5.0')->get('/destinations/'.$d->slug)->assertOk()->assertSee('09:00')->assertSee('office@example.org');
        $this->assertDatabaseHas('analytics_events', ['destination_id' => $d->id, 'event_type' => 'destination_view']);
        $this->actingAs($this->owner)->get('/business')->assertSee('Recorded views in the last 30 days · 1');
        $data = ['kind' => 'revision', 'version' => ListingWorkflow::version($d, ListingWorkflow::ownership($d->id)), 'destination_id' => $d->id, 'remove_photo' => $id] + $this->data();
        unset($data['proof']);
        $rev = $this->submit($data);
        $this->get('/listing-photos/'.$id)->assertOk();
        $this->review($rev)->assertRedirect();
        $this->get('/listing-photos/'.$id)->assertNotFound();
    }

    public function test_photo_without_recorded_rights_cannot_be_published(): void
    {
        $id = $this->submit($this->data() + ['caption' => 'test', 'photo' => $this->image(), 'rights' => 1]);
        $request = DB::table('business_requests')->where('id', $id);
        $proposal = json_decode($request->value('proposal'), true, flags: JSON_THROW_ON_ERROR);
        unset($proposal['photo_authorized']);
        $request->update(['proposal' => json_encode($proposal, JSON_THROW_ON_ERROR)]);
        $this->review($id)->assertConflict();
        $this->get('/listing-photos/'.$id)->assertNotFound();
    }

    public function test_expired_evidence_and_tampered_photos_cannot_be_approved(): void
    {
        $this->actingAs($this->owner)->post('/business/submit', $this->data() + ['caption' => 'test', 'photo' => $this->image()])->assertSessionHasErrors('photo');
        $this->actingAs($this->owner)->post('/business/submit', $this->data() + ['rights' => 1, 'caption' => 'test', 'photo' => UploadedFile::fake()->createWithContent('upload.png', $this->image()->get().'modified')])->assertSessionHasErrors('photo');
        $id = $this->submit($this->data());
        $this->travel(31)->days();
        $this->actingAs($this->admin)->get('/admin/business/requests/'.$id.'/proof')->assertNotFound();

        $this->review($id)->assertConflict();
        $this->artisan('lakbay:expire-business-evidence')->assertSuccessful();
        $this->assertDatabaseHas('business_requests', ['id' => $id, 'proof' => null, 'status' => 'expired', 'pending_key' => null]);
        $this->assertDatabaseMissing('destinations', ['official_name' => 'Example tour desk']);
    }

    public function test_rollback_reapplies_on_empty_module_without_losing_catalog(): void
    {
        $migration = require database_path('migrations/2026_12_26_043540_add_business_management.php');
        $before = DB::table('destinations')->orderBy('id')->get()->toJson();
        DB::table('role_user')->where('user_id', $this->owner->id)->delete();
        $migration->down();
        $this->assertFalse(Schema::hasTable('business_requests'));
        $migration->up();
        $this->assertSame($before, DB::table('destinations')->orderBy('id')->get()->toJson());
        $this->assertTrue(Schema::hasTable('business_ownerships'));
    }

    public function test_postgres_serializes_two_connections_contending_for_claim_and_registration_keys(): void
    {
        if (DB::connection()->getDriverName() !== 'pgsql') {
            $this->markTestSkipped('PostgreSQL concurrency');
        }
        $registration = $this->submit($this->data());
        $place = Destination::where('publication_status', 'published')->firstOrFail();
        $place->forceFill(['is_sample_data' => false])->save();
        $claim = $this->submit($this->claim($place->id));
        config(['database.connections.second_claim' => config('database.connections.pgsql')]);
        $other = DB::connection('second_claim');
        foreach ([$registration, $claim] as $id) {
            $row = DB::table('business_requests')->find($id);
            $this->assertIsObject($row);
            $other->beginTransaction();
            try {
                $other->statement("set local lock_timeout='250ms'");
                $other->table('business_requests')->insert(['kind' => $row->kind, 'proposal' => '{}', 'pending_key' => $row->pending_key]);
                $this->fail('A concurrent request reused the same key.');
            } catch (QueryException $e) {
                $this->assertSame('55P03', $e->errorInfo[0]);
            } finally {
                $other->rollBack();
            }
        }
        $this->assertDatabaseCount('business_requests', 2);
    }

    public function test_recovery_does_not_clear_suspension_or_grant_admin_access(): void
    {
        Notification::fake();
        $this->owner->business_suspended_at = now();
        $this->owner->save();
        $this->post('/forgot-password', ['email' => $this->owner->email])->assertRedirect();
        $reset = Notification::sent($this->owner, ResetPassword::class)->first();
        $this->assertNotNull($reset);
        $credentials = ['email' => $this->owner->email, 'password' => 'NewExamplePassword43'];
        $request = $credentials + ['token' => $reset->token, 'password_confirmation' => $credentials['password']];
        $this->post('/reset-password', $request)->assertRedirect('/login');
        $this->post('/reset-password', $request)->assertSessionHasErrors('email');
        $this->post('/login', $credentials)->assertRedirect();
        $this->get('/business')->assertForbidden();
        $this->get('/admin/business')->assertForbidden();
        $this->get('/account')->assertOk();
    }

    public function test_self_review_throttling_explicit_claim_and_non_owner_controls(): void
    {
        $this->actingAs($this->owner)->post('/admin/business/control/account/'.$this->admin->id, ['action' => 'restore', 'reason' => 'test'])->assertForbidden();
        $this->assertFalse(BusinessAccess::enrolled($this->admin->id));
        $this->actingAs($this->admin)->post('/business/join')->assertRedirect();
        $this->owner = $this->admin;
        $id = $this->submit($this->data());
        $this->review($id)->assertForbidden();
        $this->get('/admin/business/requests/'.$id.'/proof')->assertNotFound();
        for ($i = 0; $i < 7; $i++) {
            $this->post('/business/submit', [])->assertSessionHasErrors('kind');
        }
        $this->post('/business/submit', [])->assertStatus(429);
    }

    public function test_rejects_bad_files_duplicate_requests_and_out_of_scope_data(): void
    {
        $this->actingAs($this->owner);
        foreach (['address_line' => 'Manila', 'latitude' => 91, 'proof' => UploadedFile::fake()->createWithContent('proof.png', '<svg/>'), 'official_website_url' => 'https://127.0.0.1', 'price_max' => 30] as $key => $value) {
            $this->post('/business/submit', [$key => $value] + $this->data())->assertSessionHasErrors($key);
        }
        $this->assertDatabaseCount('business_requests', 0);
        $this->submit($this->data());
        $this->post('/business/submit', $this->data())->assertSessionHasErrors('kind');
        $this->assertDatabaseCount('business_requests', 1);
    }
}
