<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ReleaseAccessTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    private function member(string $role): User
    {
        $user = User::factory()->create();
        DB::table('role_user')->insert(['role_id' => DB::table('roles')->where('name', $role)->value('id'), 'user_id' => $user->id, 'assigned_at' => now()]);

        return $user;
    }

    public function test_browsing_release_keeps_only_staff_login_and_public_content_available(): void
    {
        config(['app.public_access' => true, 'app.browse_only' => true]);
        $this->get('/')->assertOk()->assertDontSee('temporarily unavailable')->assertSee('name="area"', false)->assertSee(route('trips.guest'))->assertHeaderMissing('X-Robots-Tag');
        $this->get('/explore')->assertOk()->assertHeaderMissing('WWW-Authenticate');
        $this->get('/login')->assertOk()->assertSee('Staff sign-in only')->assertDontSee('/register');
        foreach (['/register', '/forgot-password', '/reset-password/example', '/shared/example'] as $url) {
            $this->get($url)->assertStatus(503)->assertHeader('X-Robots-Tag', 'noindex, nofollow');
        }
        foreach (['/register', '/forgot-password', '/reset-password'] as $url) {
            $this->post($url)->assertStatus(503);
        }
        $traveler = $this->member('traveler');
        $this->post('/login', ['email' => $traveler->email, 'password' => 'password'])->assertSessionHasErrors('email');
        $this->assertGuest();
        $admin = $this->member('admin');
        $admin->forceFill(['mfa_enabled' => true])->save();
        $this->post('/login', ['email' => $admin->email, 'password' => 'password'])->assertRedirect(route('admin.overview'));
        $this->get('/admin')->assertRedirect(route('admin.mfa.challenge'));
        $this->post('/business/join')->assertStatus(503);
        $this->post('/logout')->assertRedirect();
        $this->assertGuest();
    }

    public function test_only_legacy_landing_page_redirects_to_the_public_domain(): void
    {
        config(['app.public_access' => true, 'app.browse_only' => true, 'app.url' => 'https://lakbaylink.ddnsfree.com']);
        $this->get('https://lakbaylink-staging-c21.onrender.com/?redirect=https://example.org')->assertRedirect('https://lakbaylink.ddnsfree.com/');
        $this->get('https://lakbaylink-staging-c21.onrender.com/my-trips')->assertOk();
        $this->get('https://lakbaylink.ddnsfree.com/')->assertOk()->assertSee('https://lakbaylink.ddnsfree.com/');
    }

    public function test_indexing_is_explicit_and_private_routes_remain_protected(): void
    {
        config(['app.public_access' => false]);
        $this->get('/')->assertHeader('X-Robots-Tag', 'noindex, nofollow');
        $this->get('/robots.txt')->assertSee('Disallow: /');
        $this->get('/sitemap.xml')->assertNotFound();
        config(['app.public_access' => true, 'app.url' => 'https://example.test']);
        $this->get('/')->assertOk()->assertSee('property="og:title"', false)->assertHeaderMissing('X-Robots-Tag');
        $this->get('/explore?q=private')->assertOk()->assertSee('href="https://example.test/explore"', false);
        $this->get('/robots.txt')->assertSee('Sitemap: https://example.test/sitemap.xml');
        $this->get('/sitemap.xml')->assertOk()->assertSee('<loc>https://example.test/</loc>', false)->assertDontSee('/admin');
        $this->get('/login')->assertHeader('X-Robots-Tag', 'noindex, nofollow');
        foreach (['/business', '/admin', '/admin/accounts', '/admin/operations'] as $path) {
            $this->get($path)->assertRedirect(route('login'));
        }
    }

    public function test_admin_can_suspend_reactivate_and_revoke_only_non_staff(): void
    {
        $admin = $this->member('admin');
        $guest = $this->member('traveler');
        $other = $this->member('admin');
        $input = ['reason' => 'Account review', 'action' => 'suspend'];
        $url = '/admin/accounts/'.$guest->id;
        $this->actingAs($guest)->get('/admin/accounts')->assertForbidden();
        $this->post($url, $input)->assertForbidden();
        $this->actingAs($admin)->get('/admin')->assertOk()->assertSee('Registered users');
        $this->get('/admin/accounts?role=traveler')->assertOk()->assertSee($guest->email)->assertDontSee($other->email);
        $this->get('/admin/operations')->assertOk();
        $this->post('/admin/accounts/'.$other->id, $input)->assertForbidden();
        $this->post('/admin/accounts/'.$admin->id, $input)->assertForbidden();
        DB::table('sessions')->insert(['id' => 'test-session', 'user_id' => $guest->id, 'last_activity' => time(), 'payload' => '']);
        $this->post($url, $input)->assertRedirect();
        $this->assertDatabaseMissing('sessions', ['id' => 'test-session']);
        $this->assertDatabaseHas('audit_logs', ['action' => 'account.suspend', 'entity_id' => $guest->id]);
        $this->actingAs($guest->refresh())->get('/account')->assertRedirect(route('login'));
        $this->post('/login', ['email' => $guest->email, 'password' => 'password'])->assertSessionHasErrors('email');
        $this->actingAs($admin)->post($url, ['action' => 'reactivate', 'reason' => 'Resolved'])->assertRedirect();
        $this->assertNull($guest->refresh()->suspended_at);
        $this->post($url, ['action' => 'revoke', 'reason' => 'Lost device'])->assertRedirect();
    }
}
