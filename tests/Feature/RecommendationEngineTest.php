<?php

namespace Tests\Feature;

use App\Domains\Destinations\Models\Destination;
use App\Domains\Recommendation\PreferenceInterpreter;
use App\Domains\Recommendation\RecommendationEngine;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RecommendationEngineTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_zero_explicit_requirement_violations_across_acceptance_queries(): void
    {
        $interpreter = app(PreferenceInterpreter::class);
        $engine = app(RecommendationEngine::class);
        $candidates = Destination::query()->published()->with(['city', 'primaryCategory', 'categories', 'prices.unit', 'amenities', 'atmospheres', 'cuisines'])->get();

        // Query 1: Quiet café with Wi-Fi in Davao under ₱500
        $q1 = $interpreter->interpret('Quiet café with Wi-Fi in Davao under ₱500');
        $r1 = $engine->rank($candidates, $q1);
        $this->assertNotEmpty($r1['confirmed']);
        foreach ($r1['confirmed'] as $d) {
            $this->assertSame('davao-city', $d->city->slug);
            $this->assertTrue($d->categories->contains('slug', 'cafes'));
            $this->assertLessThanOrEqual(500, $d->primary_price->amount_min_php);
            $this->assertSame('confirmed_yes', $d->amenities->firstWhere('slug', 'wifi')?->pivot?->confirmation_status);
        }

        // Query 2: Romantic dinner for two under ₱2,000 total
        $q2 = $interpreter->interpret('A romantic dinner for two under ₱2,000 total');
        $this->assertSame(2, $q2['group_size']);
        $this->assertTrue($q2['budget_detail']['is_total_group']);
        $r2 = $engine->rank($candidates, $q2);
        $this->assertNotEmpty($r2['confirmed']);
        $this->assertTrue($r2['confirmed']->contains('slug', 'huckleberry-heritage-dining-demo'));

        // Query 3: Beach resort without an overnight stay (explicit exclusion)
        $q3 = $interpreter->interpret('Beach resort without an overnight stay');
        $this->assertNotEmpty($q3['exclusions']);
        $r3 = $engine->rank($candidates, $q3);
        $this->assertNotEmpty($r3['confirmed']);
        foreach ($r3['confirmed'] as $d) {
            $this->assertTrue($d->categories->contains('slug', 'beaches'));
            $this->assertNotSame('stays', $d->primaryCategory->slug);
        }
    }

    public function test_unknown_mandatory_accessibility_goes_to_needs_confirmation_never_confirmed(): void
    {
        $interpreter = app(PreferenceInterpreter::class);
        $engine = app(RecommendationEngine::class);
        $candidates = Destination::query()->published()->with(['city', 'primaryCategory', 'categories', 'prices.unit', 'amenities', 'atmospheres', 'cuisines'])->get();

        $intent = $interpreter->interpret('Somewhere accessible for wheelchair users');
        $ranked = $engine->rank($candidates, $intent);

        foreach ($ranked['confirmed'] as $d) {
            $this->assertSame('confirmed_yes', $d->amenities->firstWhere('slug', 'accessible')?->pivot?->confirmation_status);
        }
        foreach ($ranked['needs_confirmation'] as $d) {
            $this->assertNotEmpty($d->getAttribute('unconfirmed_requirements'));
        }
    }

    public function test_no_preferences_returns_curated_fallback(): void
    {
        $interpreter = app(PreferenceInterpreter::class);
        $engine = app(RecommendationEngine::class);
        $candidates = Destination::query()->published()->with(['city', 'primaryCategory', 'categories', 'prices.unit', 'amenities', 'atmospheres', 'cuisines'])->get();

        $ranked = $engine->rank($candidates, $interpreter->interpret(''));
        $this->assertTrue($ranked['is_curated_fallback']);
        $this->assertSame('general', $ranked['profile_used']);
        $this->assertNotEmpty($ranked['confirmed']);
    }

    public function test_deterministic_ranking_is_stable_across_runs(): void
    {
        $interpreter = app(PreferenceInterpreter::class);
        $engine = app(RecommendationEngine::class);
        $candidates = Destination::query()->published()->with(['city', 'primaryCategory', 'categories', 'prices.unit', 'amenities', 'atmospheres', 'cuisines'])->get();

        $intent = $interpreter->interpret('Kanang barato lang sa Samal');
        $run1 = $engine->rank($candidates, $intent)['confirmed']->pluck('slug')->all();
        $run2 = $engine->rank($candidates->shuffle(), $intent)['confirmed']->pluck('slug')->all();

        $this->assertSame($run1, $run2);
    }

    public function test_explore_ui_separates_review_links_from_unconfirmed_requirements(): void
    {
        $response = $this->get('/explore?q='.urlencode('Somewhere accessible for wheelchair users'));

        $response->assertStatus(200);
        $response->assertSee('Wheelchair / step-free access');
        $response->assertSee('May fit — needs confirmation');
        $response->assertSee('Find reviews on Google Maps')->assertDontSee('Why?');
    }

    public function test_recommendation_engine_benchmark_on_200_synthetic_candidates(): void
    {
        $interpreter = app(PreferenceInterpreter::class);
        $engine = app(RecommendationEngine::class);
        $base = Destination::query()->published()->with(['city', 'primaryCategory', 'categories', 'prices.unit', 'amenities', 'atmospheres', 'cuisines'])->get();

        $synthetic = collect();
        for ($i = 0; $i < 20; $i++) {
            foreach ($base as $item) {
                $clone = clone $item;
                $clone->id = ($i * 100) + $item->id;
                $synthetic->push($clone);
            }
        }

        $intent = $interpreter->interpret('Quiet café with Wi-Fi in Davao under ₱500');
        $start = microtime(true);
        $ranked = $engine->rank($synthetic, $intent);
        $elapsedMs = (microtime(true) - $start) * 1000;

        $this->assertGreaterThan(10, $ranked['confirmed']->count());
        $this->assertLessThan(200, $elapsedMs, "Ranking {$synthetic->count()} candidates took {$elapsedMs}ms");
    }
}
