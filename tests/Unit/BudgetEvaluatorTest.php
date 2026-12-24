<?php

namespace Tests\Unit;

use App\Domains\Recommendation\BudgetEvaluator;
use Tests\TestCase;

class BudgetEvaluatorTest extends TestCase
{
    public function test_full_range_fit_scores_1_0(): void
    {
        $eval = new BudgetEvaluator();
        $res = $eval->evaluate(
            ['amount_min' => 180, 'amount_max' => 380, 'unit_code' => 'per_person', 'is_estimated' => true],
            ['amount' => 500, 'unit' => 'per_person', 'is_total_group' => false],
            false,
            null,
            'cafes'
        );

        $this->assertSame('confirmed_fit', $res['status']);
        $this->assertSame(1.0, $res['score']);
    }

    public function test_partial_range_fit_scores_0_65(): void
    {
        $eval = new BudgetEvaluator();
        $res = $eval->evaluate(
            ['amount_min' => 350, 'amount_max' => 1200, 'unit_code' => 'entrance_fee', 'is_estimated' => true],
            ['amount' => 500, 'unit' => 'entrance_fee', 'is_total_group' => false],
            false,
            null,
            'nature'
        );

        $this->assertSame('partial_fit', $res['status']);
        $this->assertSame(0.65, $res['score']);
    }

    public function test_incompatible_price_units_are_never_directly_compared(): void
    {
        $eval = new BudgetEvaluator();
        $res = $eval->evaluate(
            ['amount_min' => 1800, 'amount_max' => 4200, 'unit_code' => 'per_night', 'is_estimated' => true],
            ['amount' => 2000, 'unit' => 'per_person', 'is_total_group' => false],
            false,
            null,
            'stays'
        );

        $this->assertSame('incompatible_unit', $res['status']);
        $this->assertSame(0.0, $res['score']);
    }

    public function test_total_group_budget_converts_using_known_group_size(): void
    {
        $eval = new BudgetEvaluator();
        $res = $eval->evaluate(
            ['amount_min' => 450, 'amount_max' => 950, 'unit_code' => 'per_person', 'is_estimated' => true],
            ['amount' => 2000, 'unit' => null, 'is_total_group' => true],
            false,
            2,
            'dining'
        );

        // ₱2,000 total for 2 guests = ₱1,000/person; full range ₱450–₱950 fits
        $this->assertSame('confirmed_fit', $res['status']);
        $this->assertSame(1.0, $res['score']);
    }

    public function test_total_group_budget_with_unknown_group_size_is_unknown(): void
    {
        $eval = new BudgetEvaluator();
        $res = $eval->evaluate(
            ['amount_min' => 450, 'amount_max' => 950, 'unit_code' => 'per_person', 'is_estimated' => true],
            ['amount' => 2000, 'unit' => null, 'is_total_group' => true],
            false,
            null,
            'dining'
        );

        $this->assertSame('unknown', $res['status']);
    }

    public function test_soft_affordability_uses_category_relative_benchmark(): void
    {
        $eval = new BudgetEvaluator();
        $cheapCafe = $eval->evaluate(
            ['amount_min' => 140, 'amount_max' => 300, 'unit_code' => 'per_person', 'is_estimated' => true],
            null,
            true,
            null,
            'cafes'
        );
        $expensiveStay = $eval->evaluate(
            ['amount_min' => 5000, 'amount_max' => 9000, 'unit_code' => 'per_night', 'is_estimated' => true],
            null,
            true,
            null,
            'stays'
        );

        $this->assertGreaterThan($expensiveStay['score'], $cheapCafe['score']);
    }
}
