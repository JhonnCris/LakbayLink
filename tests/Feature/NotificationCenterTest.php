<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class NotificationCenterTest extends TestCase
{
    use RefreshDatabase;

    public function test_inbox_is_private_and_read_state_is_scoped_to_the_signed_in_account(): void
    {
        $this->getJson('/notifications')->assertUnauthorized();
        $this->postJson('/notifications/read')->assertUnauthorized();
        $user = User::factory()->create();
        $other = User::factory()->create();
        $this->actingAs($user)->get('/notifications')->assertRedirect(route('home').'#notifications');
        $this->get('/account')->assertSee('data-alert-setting', false)->assertDontSee('See all notifications')->assertDontSee('Notifications and preferences');
        $this->get('/notifications?panel=1')->assertOk()->assertSee('Email verified')->assertSee('Mark all as read');
        $this->getJson('/notifications')->assertJsonPath('count', 1);
        $this->post('/notifications/read', ['user_id' => $other->id])->assertRedirect('/notifications');
        $this->getJson('/notifications')->assertJsonPath('count', 0);
        $this->actingAs($other)->getJson('/notifications')->assertJsonPath('count', 1);
    }

    public function test_operational_failures_require_admin_role_and_mfa(): void
    {
        $this->seed(DatabaseSeeder::class);
        $user = User::factory()->create(['mfa_enabled' => true]);
        DB::table('audit_logs')->insert(['action' => 'mailjet.failed', 'entity_type' => 'mailjet', 'actor_role' => 'system', 'created_at' => now()]);
        $this->actingAs($user)->get('/notifications?panel=1')->assertDontSee('Email submission failed');
        DB::table('role_user')->insert(['user_id' => $user->id, 'role_id' => DB::table('roles')->where('name', 'admin')->value('id'), 'assigned_at' => now()]);
        $this->get('/notifications?panel=1')->assertDontSee('Email submission failed');
        $this->withSession(['admin_mfa_verified' => true])->get('/notifications?panel=1')->assertSee('Email submission failed');
    }

    public function test_guest_email_guidance_and_unverified_restrictions(): void
    {
        foreach (['/register', '/forgot-password'] as $path) {
            $this->get($path)->assertSee('Spam or Junk folder');
        }
        $this->actingAs(User::factory()->unverified()->create())->get('/account')->assertSee('Spam or Junk folder');
        $this->get('/trips')->assertRedirect('/account');
        $this->getJson('/saved')->assertForbidden();
    }
}
