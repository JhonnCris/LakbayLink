<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class PrivateComplaintTest extends TestCase
{
    use RefreshDatabase;

    private function reviewer(string $role): User
    {
        $user = User::factory()->create();
        DB::table('role_user')->insert(['role_id' => DB::table('roles')->where('name', $role)->value('id'), 'user_id' => $user->id, 'assigned_at' => now()]);

        return $user;
    }

    public function test_private_review_and_atomic_resolution(): void
    {
        $this->seed(DatabaseSeeder::class);
        $message = 'Davao café <script>alert(1)</script>';
        $reply = 'private@example.test';
        $this->withCookie('ll_analytics', 'accept')->withHeader('User-Agent', 'Mozilla/5.0')->get('/report-issue')->assertCookieMissing('ll_vid');
        $this->post('/report-issue/private', ['topic' => 'photo', 'details' => $message, 'reply' => $reply])->assertRedirect('/report-issue')->assertSessionMissing('_old_input');
        $report = DB::table('private_complaints')->sole();
        $this->assertStringNotContainsString($message, $report->payload);
        $this->assertStringNotContainsString($reply, $report->payload);
        $this->get('/report-issue')->assertDontSee($reply);
        $path = '/admin/complaints/'.$report->id;
        $decision = ['outcome' => 'action_taken', 'confirmed' => 1];
        $this->get('/admin/complaints')->assertRedirect('/login');
        $this->actingAs($this->reviewer('verifier'))->get('/admin/complaints')->assertForbidden();
        $this->post($path, $decision)->assertForbidden();
        $this->actingAs($this->reviewer('admin'))->get('/admin/complaints')->assertOk()
            ->assertHeader('Cache-Control', 'no-store, private')->assertSee($message)->assertDontSee($message, false)->assertSee($reply);
        $this->post($path, ['outcome' => 'duplicate'])->assertSessionHasErrors('confirmed');
        $this->assertDatabaseCount('private_complaints', 1);
        $this->post($path, $decision)->assertRedirect('/admin/complaints');
        $this->post($path, $decision)->assertNotFound();
        $this->assertDatabaseCount('private_complaints', 0);
        $this->assertDatabaseHas('audit_logs', ['action' => 'complaint.action_taken', 'changes' => null]);
        $this->assertDatabaseCount('analytics_events', 0);
    }

    public function test_invalid_reports_are_not_flashed_and_submissions_are_limited(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->post('/report-issue/private', ['topic' => 'other', 'reply' => 'bad', 'details' => str_repeat('a', 2001)])
                ->assertSessionHasErrors(['topic', 'reply', 'details'])->assertSessionMissing('_old_input');
        }
        $this->post('/report-issue/private')->assertTooManyRequests();
        $this->assertDatabaseCount('private_complaints', 0);
    }

    public function test_expired_reports_are_inaccessible_before_maintenance(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->post('/report-issue/private', ['topic' => 'privacy', 'details' => 'Expired request'])->assertRedirect();
        $id = DB::table('private_complaints')->value('id');
        DB::table('private_complaints')->update(['created_at' => now()->subDays(90)]);
        $this->post('/report-issue/private', ['topic' => 'privacy', 'details' => 'Current request'])->assertRedirect();
        $this->actingAs($this->reviewer('admin'))->get('/admin/complaints')->assertDontSee('Expired request')->assertSee('Current request');
        $this->post('/admin/complaints/'.$id, ['outcome' => 'duplicate', 'confirmed' => 1])->assertNotFound();
        $this->artisan('lakbay:maintenance')->assertSuccessful();
        $this->assertDatabaseMissing('private_complaints', ['id' => $id]);
        $this->assertDatabaseCount('private_complaints', 1);
    }
}
