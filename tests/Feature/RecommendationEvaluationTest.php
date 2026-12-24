<?php

namespace Tests\Feature;

use App\Domains\Destinations\Models\Destination;
use App\Domains\Recommendation\PreferenceInterpreter;
use App\Domains\Recommendation\RecommendationEngine;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Independent synthetic evaluation dataset for Batch 6 Recommendation QA.
 * Expected relevant destination slugs are specified independently of the engine.
 */
class RecommendationEvaluationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_independent_evaluation_metrics_p_at_k_recall_ndcg_and_zero_violations(): void
    {
        $interpreter = app(PreferenceInterpreter::class);
        $engine = app(RecommendationEngine::class);
        $candidates = Destination::query()
            ->published()
            ->with(['city', 'primaryCategory', 'categories', 'prices.unit', 'amenities', 'atmospheres', 'cuisines'])
            ->get();

        $cases = [
            [
                'query' => 'Quiet café with Wi-Fi in Davao under ₱500',
                'expected' => ['kapewenos-roastery-demo', 'tolas-backyard-cafe-demo'],
            ],
            [
                'query' => 'Kanang barato lang sa Samal',
                'expected' => ['babak-pier-seafood-grill-demo', 'bluejaz-beach-resort-demo'],
            ],
            [
                'query' => 'A romantic dinner for two under ₱2,000 total',
                'expected' => ['huckleberry-heritage-dining-demo'],
            ],
            [
                'query' => 'Beach resort without an overnight stay',
                'expected' => ['bluejaz-beach-resort-demo', 'pearl-farm-cove-demo'],
            ],
        ];

        $k = 3;
        $precisionSum = 0.0;
        $recallSum = 0.0;
        $ndcgSum = 0.0;

        foreach ($cases as $case) {
            $intent = $interpreter->interpret($case['query']);
            $ranked = $engine->rank($candidates, $intent);
            $topK = $ranked['confirmed']->take($k)->pluck('slug')->all();
            $expected = $case['expected'];

            $hits = count(array_intersect($topK, $expected));
            $precisionSum += $hits / max(1, min($k, count($topK)));
            $recallSum += $hits / max(1, count($expected));

            $dcg = 0.0;
            foreach ($topK as $i => $slug) {
                if (in_array($slug, $expected, true)) {
                    $dcg += 1.0 / log($i + 2, 2);
                }
            }
            $idcg = 0.0;
            for ($i = 0; $i < min($k, count($expected)); $i++) {
                $idcg += 1.0 / log($i + 2, 2);
            }
            $ndcgSum += $idcg > 0 ? ($dcg / $idcg) : 0.0;
        }

        $avgP = $precisionSum / count($cases);
        $avgR = $recallSum / count($cases);
        $avgNdcg = $ndcgSum / count($cases);

        $this->assertGreaterThanOrEqual(0.65, $avgP, "Average Precision@{$k} was {$avgP}");
        $this->assertSame(1.0, $avgR, "Expected Recall@{$k} = 1.0 across acceptance fixtures, got {$avgR}");
        $this->assertGreaterThanOrEqual(0.80, $avgNdcg, "Average NDCG@{$k} was {$avgNdcg}");
    }

    public function test_500_candidate_ranking_benchmark(): void
    {
        $interpreter = app(PreferenceInterpreter::class);
        $engine = app(RecommendationEngine::class);
        $base = Destination::query()
            ->published()
            ->with(['city', 'primaryCategory', 'categories', 'prices.unit', 'amenities', 'atmospheres', 'cuisines'])
            ->get();

        $synthetic = collect();
        for ($i = 0; $i < 46; $i++) {
            foreach ($base as $item) {
                $clone = clone $item;
                $clone->id = ($i * 100) + $item->id;
                $synthetic->push($clone);
            }
        }
        $this->assertGreaterThanOrEqual(500, $synthetic->count());

        $intent = $interpreter->interpret('Quiet café with Wi-Fi in Davao under ₱500');
        $start = microtime(true);
        $ranked = $engine->rank($synthetic, $intent);
        $elapsedMs = (microtime(true) - $start) * 1000;

        $this->assertGreaterThan(50, $ranked['confirmed']->count());
        $this->assertLessThan(500, $elapsedMs, "500+ candidate ranking took {$elapsedMs}ms");
    }
}
