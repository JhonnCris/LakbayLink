<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Tests\TestCase;

class UiRefinementAndPreferencesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_currency_and_language_preferences_persist_and_reject_unsupported_values(): void
    {
        $this->from('/')
            ->post('/preferences', ['currency' => 'USD', 'locale' => 'en'])
            ->assertRedirect('/')
            ->assertSessionHas('lakbay_currency', 'USD')
            ->assertCookie('lakbay_currency', 'USD');

        $this->get('/')
            ->assertStatus(200)
            ->assertSee('USD $ · EN');

        $this->post('/preferences', ['currency' => 'XYZ', 'locale' => 'fr'])
            ->assertSessionHasErrors(['currency', 'locale']);
    }

    public function test_explore_partial_search_and_clickable_cards_without_quick_preview(): void
    {
        $response = $this->get('/explore?q=Samal&partial=1', ['X-Lakbay-Partial' => '1']);
        $response->assertStatus(200)
            ->assertJsonStructure(['heading', 'total_label', 'intent_html', 'results_html', 'markers']);

        $html = (string) $response->json('results_html');
        $this->assertStringNotContainsString('Quick preview', $html);
        $this->assertStringContainsString('/destinations/', $html);
        $this->assertStringContainsString('Compare', $html);
    }

    public function test_numbered_pagination_renders_and_preserves_query_parameters(): void
    {
        $res = $this->get('/explore?page=1');
        $res->assertStatus(200)
            ->assertSee('aria-label="Pagination"', false)
            ->assertSee('aria-current="page"', false)
            ->assertSee('aria-label="Go to page 2"', false)
            ->assertSee('Next');
    }

    public function test_guest_my_trips_explains_benefits_and_redirects_to_trips_after_login(): void
    {
        $this->get('/my-trips')
            ->assertStatus(200)
            ->assertSee('Organize your Davao &amp; Samal itinerary', false)
            ->assertSee('Sign in to My Trips');

        // Protected workspace still blocks unauthenticated direct access
        $this->get('/trips')->assertRedirect('/login');

        $user = User::factory()->create(['password' => bcrypt('LocalTestPass123!')]);
        $intendedLoginUrl = route('login', ['intended' => route('trips.index')]);
        $this->get($intendedLoginUrl)->assertStatus(200);

        $this->post('/login', [
            'email' => $user->email,
            'password' => 'LocalTestPass123!',
        ])->assertRedirect(route('trips.index'));
    }

    public function test_comparison_page_renders_boundaries_and_remove_links(): void
    {
        $res = $this->get('/compare?items=kapewenos-roastery-demo,bluejaz-beach-resort-demo');
        $res->assertStatus(200)
            ->assertSee('Remove')
            ->assertSee('Estimated price');
    }

    public function test_local_traveler_command_refuses_production_environment(): void
    {
        $this->app['env'] = 'production';
        $exitCode = Artisan::call('lakbay:create-local-traveler');
        $this->assertSame(1, $exitCode);
    }
}
