<?php

namespace Tests\Feature;

use App\Domains\Administration\ResourceMonitoringService;
use App\Domains\Administration\VisitorAnalyticsService;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class AnalyticsAndResourceMonitoringTest extends TestCase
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

    public function test_bot_and_admin_requests_are_excluded_from_analytics(): void
    {
        $service = app(VisitorAnalyticsService::class);

        $botReq = Request::create('/explore', 'GET', [], [], [], ['HTTP_USER_AGENT' => 'Mozilla/5.0 HeadlessChrome/120.0']);
        $adminReq = Request::create('/admin/analytics', 'GET', [], [], [], ['HTTP_USER_AGENT' => 'Mozilla/5.0 Chrome/120.0']);
        $healthReq = Request::create('/up', 'GET', [], [], [], ['HTTP_USER_AGENT' => 'Mozilla/5.0 Chrome/120.0']);
        $resetReq = Request::create('/reset-password/secret-token-123', 'GET', [], [], [], ['HTTP_USER_AGENT' => 'Mozilla/5.0 Chrome/120.0']);
        $verifyReq = Request::create('/email/verify/1/abcdef', 'GET', [], [], [], ['HTTP_USER_AGENT' => 'Mozilla/5.0 Chrome/120.0']);
        $sharedReq = Request::create('/shared/private-share-token', 'GET', [], [], [], ['HTTP_USER_AGENT' => 'Mozilla/5.0 Chrome/120.0']);
        $realReq = Request::create('/explore', 'GET', [], [], [], ['HTTP_USER_AGENT' => 'Mozilla/5.0 (Windows NT 10.0) Chrome/120.0']);

        $this->assertTrue($service->isExcludedRequest($botReq));
        $this->assertTrue($service->isExcludedRequest($adminReq));
        $this->assertTrue($service->isExcludedRequest($healthReq));
        $this->assertTrue($service->isExcludedRequest($resetReq));
        $this->assertTrue($service->isExcludedRequest($verifyReq));
        $this->assertTrue($service->isExcludedRequest($sharedReq));
        $this->assertFalse($service->isExcludedRequest($realReq));
    }

    public function test_search_query_sanitization_redacts_pii(): void
    {
        $service = app(VisitorAnalyticsService::class);

        $clean = $service->sanitizeSearchQuery('cafe near user@example.com or +63 917 555 1234');
        $this->assertStringNotContainsString('user@example.com', (string) $clean);
        $this->assertStringNotContainsString('917 555 1234', (string) $clean);
        $this->assertStringContainsString('[redacted-email]', (string) $clean);
        $this->assertStringContainsString('[redacted-number]', (string) $clean);
    }

    public function test_private_contact_is_available_for_rights_requests(): void
    {
        config(['app.privacy_controller' => 'Example Controller', 'app.privacy_email' => 'rights@example.test']);
        foreach (['/report-issue', '/privacy', '/terms'] as $path) {
            $this->get($path)->assertOk()->assertSee('Example Controller')->assertSee('mailto:rights@example.test');
        }
    }

    public function test_tracking_requires_consent_and_omits_private_data(): void
    {
        $this->withHeader('User-Agent', 'Mozilla/5.0')->get('/')->assertCookieMissing('ll_vid');
        $this->post('/privacy/analytics', ['choice' => 'invalid'])->assertSessionHasErrors('choice');
        $this->post('/privacy/analytics', ['choice' => 'reject'])->assertCookieExpired('ll_vid');
        $this->withCookie('ll_analytics', 'reject')->get('/')->assertCookieMissing('ll_vid');
        $this->assertDatabaseCount('analytics_events', 0);
        $this->post('/privacy/analytics', ['choice' => 'accept'])->assertCookie('ll_analytics', 'accept');
        $this->actingAs(User::factory()->create())->withCookie('ll_analytics', 'accept')
            ->withHeader('Referer', 'https://private.example.test/token')->get('/explore?q=secret')->assertCookie('ll_vid');
        $this->assertDatabaseHas('analytics_sessions', ['user_id' => null, 'referrer_host' => null]);
        $this->assertDatabaseHas('analytics_events', ['path' => '/explore', 'user_id' => null, 'search_query' => null]);
        $this->get('/my-trips');
        $this->assertDatabaseCount('analytics_events', 1);
    }

    public function test_records_anonymous_and_retention_prunes_expired_events(): void
    {
        $service = app(VisitorAnalyticsService::class);
        $req = Request::create('/', 'GET', [], [], [], ['HTTP_USER_AGENT' => 'Mozilla/5.0 (iPhone; CPU iPhone OS 17_0) Safari/604.1']);

        $this->assertNull($service->recordPageView($req));
        $this->assertDatabaseCount('analytics_sessions', 0);
        $req->cookies->set('ll_analytics', 'accept');
        $req->setRouteResolver(fn () => app('router')->getRoutes()->getByName('home'));
        $token = $service->recordPageView($req);
        $this->assertNotEmpty($token);
        $this->assertDatabaseHas('analytics_events', ['event_type' => 'page_view', 'path' => '/']);
        $this->assertDatabaseHas('analytics_sessions', ['device_category' => 'mobile', 'browser_category' => 'Safari']);

        // Backdate an event beyond 90 days and verify prune removes it
        DB::table('analytics_events')->insert([
            'event_type' => 'page_view',
            'path' => '/old',
            'occurred_at' => now()->subDays(120),
            'created_at' => now()->subDays(120),
            'updated_at' => now()->subDays(120),
        ]);

        $pruned = $service->pruneExpired(90);
        $this->assertSame(1, $pruned['events_deleted']);
        $this->assertDatabaseMissing('analytics_events', ['path' => '/old']);
        $this->assertDatabaseHas('analytics_events', ['path' => '/']);
    }

    public function test_analytics_and_resource_routes_require_admin_role_and_mfa(): void
    {
        $tourist = User::factory()->create();
        $this->actingAs($tourist)->get('/admin/analytics')->assertStatus(403);
        $this->actingAs($tourist)->get('/admin/resources')->assertStatus(403);
        $this->actingAs($tourist)->get('/admin/analytics/export')->assertStatus(403);

        $admin = $this->makeAdmin();
        $this->actingAs($admin)->get('/admin/analytics')->assertStatus(200)->assertSee('Visitor analytics');
        $this->actingAs($admin)->get('/admin/resources')->assertStatus(200)->assertSee('Free-tier resource usage');

        // Enrolled admin without MFA session verification must be redirected to challenge
        $admin->forceFill(['mfa_enabled' => true])->save();
        $this->actingAs($admin)
            ->withSession(['admin_mfa_verified' => false])
            ->get('/admin/analytics')
            ->assertRedirect(route('admin.mfa.challenge'));
    }

    public function test_manual_capture_cannot_hide_an_overdue_or_failed_daily_check(): void
    {
        $this->actingAs($this->makeAdmin());
        $this->get('/admin/resources')->assertSee('No record');
        $record = static function (string $state, int $hours): void {
            DB::table('audit_logs')->insert([
                'entity_type' => 'maintenance', 'actor_role' => 'system',
                'action' => 'maintenance.snapshot-resources.'.$state,
                'created_at' => now()->subHours($hours),
            ]);
        };
        $record('completed', 37);
        $this->post('/admin/resources/snapshot')->assertRedirect();
        $this->get('/admin/resources')->assertSee('Overdue');
        $record('completed', 3);
        $this->get('/admin/resources')->assertSee('Up to date');
        $record('failed', 1);
        $this->get('/admin/resources')->assertSee('Last run failed');
    }

    public function test_csv_export_and_resource_warning_thresholds_and_config_update(): void
    {
        $admin = $this->makeAdmin();
        $monitor = app(ResourceMonitoringService::class);

        $this->assertSame('normal', $monitor->classifyWarning(50.0));
        $this->assertSame('approaching', $monitor->classifyWarning(72.0));
        $this->assertSame('high', $monitor->classifyWarning(88.0));
        $this->assertSame('critical', $monitor->classifyWarning(96.0));
        $this->assertSame('limit_reached', $monitor->classifyWarning(102.0));
        $this->assertSame('unavailable', $monitor->classifyWarning(null));

        $csv = $this->actingAs($admin)->get('/admin/analytics/export?range=7d');
        $csv->assertStatus(200);
        $this->assertStringContainsString('text/csv', (string) $csv->headers->get('Content-Type'));
        $this->assertDatabaseHas('audit_logs', ['action' => 'analytics.export_csv']);

        // Ensure default quota configs exist, then update mailjet
        $monitor->seedDefaultConfigs();
        $this->actingAs($admin)->post('/admin/resources/mailjet/config', [
            'plan_name' => 'Free Tier Verified',
            'monthly_allowance' => 6000,
            'daily_allowance' => 200,
            'monthly_cost_php' => 0,
            'warn_approaching_pct' => 70,
            'warn_high_pct' => 85,
            'warn_critical_pct' => 95,
            'notes' => 'Checked against dashboard.',
        ])->assertRedirect();

        $this->assertDatabaseHas('resource_quota_configs', ['service_key' => 'mailjet', 'plan_name' => 'Free Tier Verified']);
        $this->assertDatabaseHas('audit_logs', ['action' => 'resources.config_updated']);

        $this->actingAs($admin)->post('/admin/resources/snapshot')->assertRedirect();
        $this->assertGreaterThan(0, DB::table('resource_usage_snapshots')->count());
    }
}
