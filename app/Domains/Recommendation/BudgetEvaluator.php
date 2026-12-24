<?php

namespace App\Domains\Recommendation;

/**
 * Deterministic, category-aware budget compatibility evaluator.
 *
 * Strictly preserves original currency (PHP) and pricing unit.
 * Never compares incompatible units directly (e.g., per_person vs per_night).
 */
class BudgetEvaluator
{
    /**
     * Evaluate a destination's primary price against an explicit numeric budget
     * or a soft category-relative affordability preference.
     *
     * @param array{amount_min: float, amount_max: ?float, unit_code: ?string, is_estimated: bool}|null $price
     * @param array{amount: float, unit: ?string, is_total_group: bool}|null $explicitBudget
     * @return array{
     *     status: string,          // confirmed_fit | partial_fit | mismatch | unknown | incompatible_unit | not_applicable
     *     score: float|null,       // 0.0 to 1.0 when applicable
     *     note: string|null
     * }
     */
    public function evaluate(
        ?array $price,
        ?array $explicitBudget,
        bool $softAffordable,
        ?int $groupSize,
        string $categorySlug = 'general'
    ): array {
        if ($explicitBudget === null && ! $softAffordable) {
            return ['status' => 'not_applicable', 'score' => null, 'note' => null];
        }

        if ($price === null) {
            return ['status' => 'unknown', 'score' => 0.0, 'note' => 'Price information not yet confirmed'];
        }

        $min = (float) $price['amount_min'];
        $max = isset($price['amount_max']) && $price['amount_max'] !== null ? (float) $price['amount_max'] : $min;
        $priceUnit = $price['unit_code'] ?? null;

        // Case 1: Explicit numeric budget
        if ($explicitBudget !== null) {
            $budgetAmount = (float) $explicitBudget['amount'];
            $budgetUnit = $explicitBudget['unit'] ?? null;
            $isTotalGroup = (bool) ($explicitBudget['is_total_group'] ?? false);

            // Handle total-group budget converted to per-person equivalent when group size is known
            if ($isTotalGroup && $priceUnit === 'per_person' && $groupSize !== null && $groupSize > 0) {
                $effectiveBudget = $budgetAmount / $groupSize;
                return $this->compareRange(
                    $min,
                    $max,
                    $effectiveBudget,
                    "for {$groupSize} guests (≈₱".number_format($effectiveBudget, 0).' per person)'
                );
            }

            // Reject incompatible explicit units (e.g. per_night budget vs per_person dining price)
            if ($budgetUnit !== null && $priceUnit !== null) {
                $compatible = config("recommendation.compatible_units.{$budgetUnit}", [$budgetUnit]);
                if (! in_array($priceUnit, $compatible, true)) {
                    return [
                        'status' => 'incompatible_unit',
                        'score' => 0.0,
                        'note' => "Price unit ({$priceUnit}) differs from your budget basis ({$budgetUnit})",
                    ];
                }
            }

            // If user specified "total" for a group but group size is unknown & price is per_person
            if ($isTotalGroup && $priceUnit === 'per_person' && ($groupSize === null || $groupSize <= 0)) {
                return [
                    'status' => 'unknown',
                    'score' => 0.3,
                    'note' => 'Total group budget cannot be verified without guest count',
                ];
            }

            $unitLabel = $priceUnit ? str_replace('_', ' ', $priceUnit) : 'applicable rate';
            return $this->compareRange($min, $max, $budgetAmount, "({$unitLabel})");
        }

        // Case 2: Soft category-relative affordability ("barato", "affordable", "cheap")
        $benchmark = (float) config("recommendation.affordability_benchmarks.{$categorySlug}", config('recommendation.affordability_benchmarks.general', 500));
        if ($min <= $benchmark * 0.65) {
            return ['status' => 'confirmed_fit', 'score' => 1.0, 'note' => 'Budget-friendly pricing for this category'];
        }
        if ($min <= $benchmark) {
            return ['status' => 'confirmed_fit', 'score' => 0.8, 'note' => 'Moderate pricing for this category'];
        }
        if ($min <= $benchmark * 1.6) {
            return ['status' => 'partial_fit', 'score' => 0.45, 'note' => 'Higher-range pricing'];
        }

        return ['status' => 'partial_fit', 'score' => 0.2, 'note' => 'Premium pricing tier'];
    }

    /**
     * @return array{status: string, score: float, note: string}
     */
    private function compareRange(float $min, float $max, float $limit, string $context): array
    {
        if ($max <= $limit) {
            return [
                'status' => 'confirmed_fit',
                'score' => 1.0,
                'note' => 'Full price range fits within ₱'.number_format($limit, 0)." {$context}",
            ];
        }

        if ($min <= $limit) {
            return [
                'status' => 'partial_fit',
                'score' => 0.65,
                'note' => 'Some options start at ₱'.number_format($min, 0).', within ₱'.number_format($limit, 0)." {$context}",
            ];
        }

        return [
            'status' => 'mismatch',
            'score' => 0.0,
            'note' => 'Starts above ₱'.number_format($limit, 0)." {$context}",
        ];
    }
}
