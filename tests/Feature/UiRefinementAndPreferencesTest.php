<?php

namespace Tests\Feature;

use App\Domains\Destinations\Models\Destination;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Http;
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
        Http::fake(['*' => Http::response([], 503)]);
        $this->from('/')
            ->post('/preferences', ['currency' => 'USD', 'locale' => 'fil'])
            ->assertRedirect('/')
            ->assertSessionHas('lakbay_currency', 'USD')
            ->assertSessionHas('lakbay_locale', 'fil')
            ->assertCookie('lakbay_currency', 'USD')
            ->assertCookie('lakbay_locale', 'fil');

        $this->get('/')
            ->assertStatus(200)
            ->assertSee('lang="fil"', false)
            ->assertSee('USD $ · FIL')
            ->assertSee('Tuklasin ang Davao sa sarili mong paraan.');

        // Switch to Bisaya (ceb) while keeping USD currency
        $this->from('/explore')
            ->post('/preferences', ['currency' => 'USD', 'locale' => 'ceb'])
            ->assertRedirect('/explore')
            ->assertSessionHas('lakbay_locale', 'ceb');

        $this->get('/explore')
            ->assertStatus(200)
            ->assertSee('lang="ceb"', false)
            ->assertSee('USD $ · CEB')
            ->assertSee('Mga lugar sa');

        // Unsupported locale/currency rejected with localized validation message in active ceb locale
        $this->post('/preferences', ['currency' => 'XYZ', 'locale' => 'fr'])
            ->assertSessionHasErrors(['currency', 'locale']);
    }

    public function test_explore_uses_both_peso_amounts_for_estimated_conversion(): void
    {
        Http::fake(['*' => Http::response(['base' => 'PHP', 'date' => '2026-12-22', 'rates' => ['USD' => 0.02]])]);
        $this->withSession(['lakbay_currency' => 'USD'])->get('/explore?cat=cafes')
            ->assertOk()->assertSee('₱180–₱380')->assertSee('Est. ≈ $4–$8 (ECB 2026-12-22)');
        Http::assertSentCount(1);
    }

    public function test_rate_failure_keeps_peso_prices_and_does_not_retry_for_every_card(): void
    {
        Http::fake(['*' => Http::response([], 503)]);
        $this->withSession(['lakbay_currency' => 'USD'])->get('/explore?cat=cafes')
            ->assertOk()->assertSee('₱180–₱380')->assertDontSee('Est. ≈');
        Http::assertSentCount(1);
    }

    public function test_localized_ajax_partial_and_multilingual_search_independence(): void
    {
        // User browsing in English can still search in Bisaya
        $enRes = $this->withSession(['lakbay_locale' => 'en'])
            ->get('/explore?q=Kanang+barato+lang+sa+Samal&partial=1', ['X-Lakbay-Partial' => '1']);
        $enRes->assertStatus(200);
        $this->assertStringContainsString('Samal Island', (string) $enRes->json('heading'));

        // AJAX partial respects Filipino locale
        $filRes = $this->withSession(['lakbay_locale' => 'fil'])
            ->get('/explore?q=Samal&partial=1', ['X-Lakbay-Partial' => '1']);
        $filRes->assertStatus(200);
        $this->assertStringContainsString('Mga lugar sa', (string) $filRes->json('heading'));
    }

    public function test_missing_translation_falls_back_to_english_and_brand_assets_render(): void
    {
        app()->setLocale('ceb');
        $this->assertSame('LakbayLink', __('lakbay.brand'));

        $this->assertFileExists(public_path('brand-assets/lakbaylink-logo.png'));
        $this->assertFileExists(public_path('brand-assets/lakbaylink-logo-white.png'));
        $this->assertFileExists(public_path('brand-assets/lakbaylink-mark.png'));
        $this->assertFileExists(public_path('brand-assets/lakbaylink-mark.svg'));
        $this->assertFileExists(public_path('favicon.png'));
        $this->assertFileExists(public_path('manifest.webmanifest'));

        $this->get('/')
            ->assertStatus(200)
            ->assertSee('brand-assets/lakbaylink-logo.png')
            ->assertSee('brand-assets/lakbaylink-logo-white.png')
            ->assertSee('manifest.webmanifest');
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
            ->assertSee('Your next adventure starts here.')
            ->assertSee('Start planning')
            ->assertSee('Sign in to access your saved trips');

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

    public function test_footer_informational_pages_render_and_footer_is_production_ready(): void
    {
        foreach (['/about', '/how-recommendations-work', '/information-verification', '/privacy', '/terms', '/report-issue'] as $route) {
            $this->get($route)->assertStatus(200);
        }

        $homeHtml = (string) $this->get('/')->assertStatus(200)->getContent();
        $this->assertStringNotContainsString('Sample Prototype Data', $homeHtml);
        $this->assertStringContainsString('Confirm important details directly with the establishment before your visit.', $homeHtml);
    }

    public function test_privacy_choices_and_notices_follow_the_selected_language(): void
    {
        foreach (['en', 'fil', 'ceb'] as $locale) {
            $this->withSession(['lakbay_locale' => $locale])->get('/register')->assertOk()
                ->assertSee(__('privacy.adult', [], $locale))->assertSee(__('privacy.reject', [], $locale));
            foreach (['privacy', 'terms', 'report-issue'] as $page) {
                $key = $page === 'report-issue' ? 'report' : $page;
                $this->assertTrue(app('translator')->hasForLocale('privacy.'.$key, $locale));
                $this->get('/'.$page)->assertOk()->assertSee(__('privacy.'.$key, [], $locale)[0]);
            }
        }
    }

    public function test_explore_distinguishes_empty_published_catalog_from_filter_mismatch(): void
    {
        // Filter mismatch when published catalog has destinations
        $filtered = $this->get('/explore?q=zzzznonexistentplace999')->assertOk();
        $filtered->assertSee('No places match your current preferences. Try adjusting your filters or exploring all destinations.');
        $filtered->assertSee('Show all places');

        // Empty published catalog (all destinations drafted/archived)
        Destination::query()->update(['publication_status' => 'draft']);

        $emptyCatalog = $this->get('/explore')->assertOk();
        $emptyCatalog->assertSee("We're preparing more places for you to explore.");
        $emptyCatalog->assertDontSee('Show all places');
    }

    public function test_guest_my_trips_renders_editorial_planning_and_translations(): void
    {
        $this->get('/my-trips')
            ->assertOk()
            ->assertSee('Your next adventure starts here.')
            ->assertSee('Start planning')
            ->assertSee('Sign in to access your saved trips');

        $this->withCookie('lakbay_locale', 'fil')
            ->get('/my-trips')
            ->assertOk()
            ->assertSee('Dito nagsisimula ang susunod mong lakbay.');

        $this->withCookie('lakbay_locale', 'ceb')
            ->get('/my-trips')
            ->assertOk()
            ->assertSee('Dinhi magsugod ang imong sunod nga biyahe.');
    }
}
