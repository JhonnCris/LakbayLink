<?php

namespace App\Domains\TripPlanning;

use App\Domains\TripPlanning\Models\Itinerary;
use App\Domains\TripPlanning\Models\ItineraryActivity;

/**
 * Exact integer-centavo monetary calculator for trip budgeting.
 * Avoids floating-point rounding errors entirely.
 *
 * Rules:
 * - per_person / entrance_fee: amount × travelers_count (if unknown, marked incomplete)
 * - per_night: amount × rooms_count × nights_count (if rooms/nights missing, marked incomplete)
 * - per_group / per_cottage / custom flat: amount × unit_quantity (never multiplied by travelers!)
 * - manual override: respected as exact total centavos; never silently overwritten
 */
class TripBudgetCalculator
{
    /**
     * @return array{
     *     planned_budget_centavos: int|null,
     *     has_known_cost: bool,
     *     total_min_centavos: int,
     *     total_max_centavos: int,
     *     remaining_min_centavos: int|null,
     *     remaining_max_centavos: int|null,
     *     is_partial: bool,
     *     unknown_count: int,
     *     breakdown: array<string, array{min_centavos: int, max_centavos: int, count: int}>,
     *     items: array<int, array<string, mixed>>,
     *     warnings: array<int, string>
     * }
     */
    public function calculate(Itinerary $itinerary): array
    {
        $travelers = $itinerary->travelers_count;
        $nights = $itinerary->nights_count;
        $plannedCentavos = $itinerary->budget_limit_php !== null
            ? (int) round($itinerary->budget_limit_php * 100)
            : null;

        $totalMin = 0;
        $totalMax = 0;
        $unknownCount = 0;
        $breakdown = [];
        $items = [];
        $warnings = [];

        foreach ($itinerary->days as $day) {
            foreach ($day->activities as $act) {
                $itemCalc = $this->calculateActivity($act, $travelers, $nights);
                $items[] = $itemCalc;

                if ($itemCalc['status'] === 'unknown' || $itemCalc['status'] === 'incomplete') {
                    $unknownCount++;
                    if ($itemCalc['note']) {
                        $warnings[] = "{$act->title}: {$itemCalc['note']}";
                    }

                    continue;
                }

                $totalMin += $itemCalc['min_centavos'];
                $totalMax += $itemCalc['max_centavos'];

                $cat = $act->expense_category ?: 'activity';
                if (! isset($breakdown[$cat])) {
                    $breakdown[$cat] = ['min_centavos' => 0, 'max_centavos' => 0, 'count' => 0];
                }
                $breakdown[$cat]['min_centavos'] += $itemCalc['min_centavos'];
                $breakdown[$cat]['max_centavos'] += $itemCalc['max_centavos'];
                $breakdown[$cat]['count']++;
            }
        }

        // Check for unpublished/unavailable destinations in itinerary
        foreach ($itinerary->days as $day) {
            foreach ($day->activities as $act) {
                if ($act->destination_id !== null && $act->destination && $act->destination->publication_status !== 'published') {
                    $warnings[] = "{$act->title}: This destination is no longer available in public discovery.";
                }
            }
        }

        $remainingMin = $plannedCentavos !== null && ! $unknownCount ? ($plannedCentavos - $totalMax) : null;
        $remainingMax = $plannedCentavos !== null && ! $unknownCount ? ($plannedCentavos - $totalMin) : null;

        return [
            'has_known_cost' => count($items) > $unknownCount,
            'planned_budget_centavos' => $plannedCentavos,
            'total_min_centavos' => $totalMin,
            'total_max_centavos' => $totalMax,
            'remaining_min_centavos' => $remainingMin,
            'remaining_max_centavos' => $remainingMax,
            'is_partial' => $unknownCount > 0,
            'unknown_count' => $unknownCount,
            'breakdown' => $breakdown,
            'items' => $items,
            'warnings' => array_values(array_unique($warnings)),
        ];
    }

    /**
     * @return array{
     *     activity_id: int,
     *     status: string, // ok | unknown | incomplete
     *     min_centavos: int,
     *     max_centavos: int,
     *     source: string,
     *     note: string|null
     * }
     */
    public function calculateActivity(ItineraryActivity $act, ?int $travelers, ?int $nights): array
    {
        $minBase = $act->estimated_min_centavos;
        $maxBase = $act->estimated_max_centavos ?? $minBase;

        if ($minBase === null) {
            if ($act->estimated_cost_php > 0) {
                $minBase = (int) round($act->estimated_cost_php * 100);
                $maxBase = $minBase;
            } else {
                return [
                    'activity_id' => $act->id,
                    'status' => 'unknown',
                    'min_centavos' => 0,
                    'max_centavos' => 0,
                    'source' => 'unknown',
                    'note' => 'Cost not yet entered.',
                ];
            }
        }

        // Manual override is already treated as exact total line item cost
        if ($act->is_manual_override || $act->cost_source === 'user_override') {
            return [
                'activity_id' => $act->id,
                'status' => 'ok',
                'min_centavos' => $minBase,
                'max_centavos' => $maxBase,
                'source' => 'user_override',
                'note' => null,
            ];
        }

        $unit = $act->price_unit;
        $qty = max(1, (int) ($act->unit_quantity ?: 1));

        // Per-person / entrance fee × travelers
        if (in_array($unit, ['per_person', 'entrance_fee', 'day_tour', 'per_activity'], true)) {
            if ($travelers === null || $travelers < 1) {
                return [
                    'activity_id' => $act->id,
                    'status' => 'incomplete',
                    'min_centavos' => 0,
                    'max_centavos' => 0,
                    'source' => $act->cost_source,
                    'note' => 'Set traveler count to calculate per-person cost.',
                ];
            }

            return [
                'activity_id' => $act->id,
                'status' => 'ok',
                'min_centavos' => $minBase * $travelers,
                'max_centavos' => $maxBase * $travelers,
                'source' => $act->cost_source,
                'note' => null,
            ];
        }

        // Per-night accommodation: rate × rooms × nights
        if ($unit === 'per_night') {
            $rooms = $act->rooms_count;
            if ($rooms === null || $rooms < 1 || $nights === null || $nights < 1) {
                return [
                    'activity_id' => $act->id,
                    'status' => 'incomplete',
                    'min_centavos' => 0,
                    'max_centavos' => 0,
                    'source' => $act->cost_source,
                    'note' => 'Set rooms and nights to calculate accommodation cost.',
                ];
            }

            return [
                'activity_id' => $act->id,
                'status' => 'ok',
                'min_centavos' => $minBase * $rooms * $nights,
                'max_centavos' => $maxBase * $rooms * $nights,
                'source' => $act->cost_source,
                'note' => null,
            ];
        }

        // Group, cottage, or flat custom expense — NEVER multiply by travelers!
        return [
            'activity_id' => $act->id,
            'status' => 'ok',
            'min_centavos' => $minBase * $qty,
            'max_centavos' => $maxBase * $qty,
            'source' => $act->cost_source,
            'note' => null,
        ];
    }

    public static function formatPhp(int $centavos): string
    {
        $sign = $centavos < 0 ? '-' : '';
        $abs = abs($centavos);
        $pesos = intdiv($abs, 100);
        $rem = $abs % 100;

        return $rem === 0
            ? "{$sign}₱".number_format($pesos)
            : "{$sign}₱".number_format($pesos).'.'.str_pad((string) $rem, 2, '0', STR_PAD_LEFT);
    }

    public static function formatRange(int $minCentavos, int $maxCentavos): string
    {
        if ($minCentavos === $maxCentavos) {
            return self::formatPhp($minCentavos);
        }

        return self::formatPhp($minCentavos).'–'.self::formatPhp($maxCentavos);
    }
}
