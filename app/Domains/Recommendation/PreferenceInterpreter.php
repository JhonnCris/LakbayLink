<?php

namespace App\Domains\Recommendation;

/**
 * Deterministic multilingual (EN / Filipino / Bisaya / mixed) preference interpreter.
 * Zero paid-AI dependency.
 *
 * Strictly classifies recognized tokens into:
 * - explicit: stated mandatory requirements (location, category, numeric budget, amenities, accessibility, dietary)
 * - soft: non-excluding relevance preferences (affordable, quiet, romantic, family-friendly, scenic)
 * - exclusions: explicit negative requirements (e.g., "without an overnight stay", "no overnight")
 * - suggestions: optional contextual refinements (never silently applied)
 * - unspecified: dimensions not mentioned by the user (never treated as negative)
 */
class PreferenceInterpreter
{
    /**
     * @return array{
     *     raw_query: string,
     *     explicit: array<int, array<string, mixed>>,
     *     soft: array<int, array<string, mixed>>,
     *     exclusions: array<int, array<string, mixed>>,
     *     suggestions: array<int, array{key: string, value: string|int, label: string}>,
     *     group_size: int|null,
     *     budget_detail: array{amount: float, unit: string|null, is_total_group: bool}|null,
     *     unspecified: array<int, string>,
     *     is_ambiguous: bool,
     *     has_unsupported_hint: bool
     * }
     */
    public function interpret(string $rawQuery): array
    {
        $q = trim(mb_strtolower($rawQuery));
        $explicit = [];
        $soft = [];
        $exclusions = [];
        $suggestions = [];
        $groupSize = null;
        $budgetDetail = null;

        if ($q === '') {
            return [
                'raw_query' => '',
                'explicit' => [],
                'soft' => [],
                'exclusions' => [],
                'suggestions' => [],
                'group_size' => null,
                'budget_detail' => null,
                'unspecified' => ['category', 'location', 'budget', 'atmosphere', 'amenities'],
                'is_ambiguous' => false,
                'has_unsupported_hint' => false,
            ];
        }

        // 1. Explicit Exclusions / Negative Preferences (check BEFORE positive matching!)
        $excludeOvernight = (bool) preg_match('/(?:without|no|not|dili|ayaw)\s+(?:an\s+)?overnight(?:\s+stay)?/iu', $q);
        if ($excludeOvernight) {
            $exclusions[] = ['key' => 'overnight', 'value' => 'no_overnight', 'label' => 'Day trip only (no overnight)', 'kind' => 'exclusion'];
        }

        $excludeCrowds = (bool) preg_match('/(?:dili|not|no|avoid|without)\s+(?:too\s+)?crowded/iu', $q);
        if ($excludeCrowds) {
            $soft[] = ['key' => 'atmosphere', 'value' => 'quiet', 'label' => 'Quiet & uncrowded', 'kind' => 'soft'];
        }

        // 2. Group Size Extraction
        if (preg_match('/\b(?:for|good for|group of)\s+(?:two|2|couple)\b|pang-?date/iu', $q)) {
            $groupSize = 2;
        } elseif (preg_match('/\b(?:for|good for|group of)\s+(\d{1,2})\s*(?:adults?|people|persons?|guests?|pax)?\b/iu', $q, $gm)) {
            $groupSize = (int) $gm[1];
        } elseif (preg_match('/\bfor\s+(three|four|five|six)\s*(?:adults?|people|persons?|guests?|pax)?\b/iu', $q, $wm)) {
            $wordMap = ['three' => 3, 'four' => 4, 'five' => 5, 'six' => 6];
            $groupSize = $wordMap[strtolower($wm[1])] ?? null;
        }

        // 3. Explicit Category (only when clearly named)
        if (preg_match('/\b(caf[eé]s?|coffee|kape)\b/iu', $q)) {
            $explicit[] = ['key' => 'category', 'value' => 'cafes', 'label' => 'Cafés', 'kind' => 'explicit'];
        } elseif (preg_match('/\b(beach(?:es)?|resort(?:s)?|dagat)\b/iu', $q)) {
            $explicit[] = ['key' => 'category', 'value' => 'beaches', 'label' => 'Beaches & Resorts', 'kind' => 'explicit'];
        } elseif (preg_match('/\b(hotels?|accommodations?)\b/iu', $q)) {
            $explicit[] = ['key' => 'category', 'value' => 'hotels', 'label' => 'Hotels', 'kind' => 'explicit'];
        } elseif (preg_match('/\b(staycations?|villas?|retreats?)\b/iu', $q) || (! $excludeOvernight && preg_match('/\bovernight\b/iu', $q))) {
            $explicit[] = ['key' => 'category', 'value' => 'stays', 'label' => 'Stays', 'kind' => 'explicit'];
        } elseif (preg_match('/\b(nature|mountains?|hik(?:e|ing)|parks?|eden|bukid|trails?)\b/iu', $q)) {
            $explicit[] = ['key' => 'category', 'value' => 'nature', 'label' => 'Nature', 'kind' => 'explicit'];
        } elseif (preg_match('/\b(museums?|heritage|cultural|historical)\b/iu', $q)) {
            $explicit[] = ['key' => 'category', 'value' => 'culture', 'label' => 'Culture & Heritage', 'kind' => 'explicit'];
        } elseif (preg_match('/\b(island\s*hopping|snorkeling|recreation|activities)\b/iu', $q)) {
            $explicit[] = ['key' => 'category', 'value' => 'recreation', 'label' => 'Recreation', 'kind' => 'explicit'];
        } elseif (preg_match('/\b(restaurants?|dinner|lunch|eat|kaon|food|dining|seafood)\b/iu', $q)) {
            $explicit[] = ['key' => 'category', 'value' => 'dining', 'label' => 'Dining', 'kind' => 'explicit'];
        }

        // 4. Explicit Location
        if (preg_match('/\b(samal|igacos|babak|kaputian|peñaplata)\b/iu', $q)) {
            $explicit[] = ['key' => 'area', 'value' => 'samal', 'label' => 'Samal Island', 'kind' => 'explicit'];
        } elseif (preg_match('/\b(davao|downtown|poblacion|obrero|matina|toril|city center)\b/iu', $q)) {
            $explicit[] = ['key' => 'area', 'value' => 'davao', 'label' => 'Davao City', 'kind' => 'explicit'];
        }

        // 5. Cuisine / Food preference
        if (preg_match('/\bseafood\b/iu', $q)) {
            $soft[] = ['key' => 'cuisine', 'value' => 'seafood', 'label' => 'Seafood', 'kind' => 'soft'];
        }

        // 6. Explicit Numeric Budget + Unit vs. Soft Affordability (never invent ₱500 cutoff!)
        if (preg_match('/(?:under|below|max|<=|₱|php|budget)\s*₱?\s*([\d,]{2,7})(?:\s*(total|per\s*person|per\s*night|entrance(?:\s*fee)?|per\s*group))?/iu', $q, $bm)) {
            $rawAmount = (float) str_replace(',', '', $bm[1]);
            $amount = floor($rawAmount) === $rawAmount ? (int) $rawAmount : $rawAmount;
            $rawUnit = isset($bm[2]) ? trim(strtolower($bm[2])) : '';
            $isTotal = $rawUnit === 'total';
            $unitCode = match (true) {
                str_contains($rawUnit, 'night') => 'per_night',
                str_contains($rawUnit, 'person') => 'per_person',
                str_contains($rawUnit, 'entrance') => 'entrance_fee',
                str_contains($rawUnit, 'group') => 'per_group',
                default => null,
            };

            $budgetDetail = [
                'amount' => $amount,
                'unit' => $unitCode,
                'is_total_group' => $isTotal,
            ];

            $labelSuffix = $isTotal ? ' total' : ($unitCode ? ' '.str_replace('_', ' ', $unitCode) : '');
            $explicit[] = [
                'key' => 'budget',
                'value' => $amount,
                'unit' => $unitCode,
                'is_total_group' => $isTotal,
                'label' => 'Under ₱'.number_format($amount, 0).$labelSuffix,
                'kind' => 'explicit',
            ];
        } elseif (preg_match('/\b(barato|affordable|cheap|tipid|mura|budget-friendly)\b/iu', $q)) {
            $soft[] = ['key' => 'affordability', 'value' => 'affordable', 'label' => 'Affordable options', 'kind' => 'soft'];
            $suggestions[] = ['key' => 'budget', 'value' => 500, 'label' => 'Try under ₱500'];
        }

        // 7. Soft Atmosphere & Social Context (EN / FIL / BIS)
        $hasQuiet = collect($soft)->contains(fn ($c) => $c['value'] === 'quiet');
        if (! $hasQuiet && preg_match('/\b(quiet|peaceful|calm|chill|hilom|relax|study|mag-?study)\b/iu', $q)) {
            $soft[] = ['key' => 'atmosphere', 'value' => 'quiet', 'label' => 'Quiet & uncrowded', 'kind' => 'soft'];
        }
        if (preg_match('/\b(romantic|pang-?date|date)\b/iu', $q)) {
            $soft[] = ['key' => 'atmosphere', 'value' => 'romantic', 'label' => 'Good for two', 'kind' => 'soft'];
        }
        if (preg_match('/\b(family|children|kids|pamilya)\b/iu', $q)) {
            $soft[] = ['key' => 'atmosphere', 'value' => 'family', 'label' => 'Family-friendly', 'kind' => 'soft'];
        }
        if (preg_match('/\b(barkada|friends|group)\b/iu', $q)) {
            $soft[] = ['key' => 'atmosphere', 'value' => 'barkada', 'label' => 'Great for groups', 'kind' => 'soft'];
        }
        if (preg_match('/\b(scenic|view|sunset)\b/iu', $q)) {
            $soft[] = ['key' => 'atmosphere', 'value' => 'scenic', 'label' => 'Scenic views', 'kind' => 'soft'];
        }

        // 8. Explicit Amenities, Dietary & Accessibility
        if (preg_match('/\b(wi-?fi|internet)\b/iu', $q)) {
            $explicit[] = ['key' => 'amenity', 'value' => 'wifi', 'label' => 'Has Wi-Fi', 'kind' => 'explicit'];
        }
        if (preg_match('/\b(outlets?|sockets?|plugs?)\b/iu', $q)) {
            $explicit[] = ['key' => 'amenity', 'value' => 'outlets', 'label' => 'Power outlets', 'kind' => 'explicit'];
        }
        if (preg_match('/\b(swimming\s+)?pool\b/iu', $q)) {
            $explicit[] = ['key' => 'amenity', 'value' => 'pool', 'label' => 'Swimming pool', 'kind' => 'explicit'];
        }
        if (preg_match('/\bcottages?\b/iu', $q)) {
            $explicit[] = ['key' => 'amenity', 'value' => 'cottages', 'label' => 'Open cottages', 'kind' => 'explicit'];
        }
        if (preg_match('/\b(wheelchair|step-?free|accessible)\b/iu', $q)) {
            $explicit[] = ['key' => 'amenity', 'value' => 'accessible', 'label' => 'Wheelchair / step-free access', 'kind' => 'explicit'];
        }
        if (preg_match('/\b(vegetarian|vegan|halal)\b/iu', $q, $dm)) {
            $diet = strtolower($dm[1]);
            $explicit[] = ['key' => 'dietary', 'value' => $diet, 'label' => ucfirst($diet).'-friendly', 'kind' => 'explicit'];
        }

        // 9. Determine unspecified dimensions (never treated as negative)
        $hasCategory = collect($explicit)->contains(fn ($c) => $c['key'] === 'category');
        $hasArea = collect($explicit)->contains(fn ($c) => $c['key'] === 'area');
        $hasBudget = $budgetDetail !== null || collect($soft)->contains(fn ($c) => $c['key'] === 'affordability');
        $hasAtmosphere = collect($soft)->contains(fn ($c) => $c['key'] === 'atmosphere');
        $hasAmenity = collect($explicit)->contains(fn ($c) => $c['key'] === 'amenity');

        $unspecified = [];
        if (! $hasCategory) $unspecified[] = 'category';
        if (! $hasArea) $unspecified[] = 'location';
        if (! $hasBudget) $unspecified[] = 'budget';
        if (! $hasAtmosphere) $unspecified[] = 'atmosphere';
        if (! $hasAmenity) $unspecified[] = 'amenities';

        // 10. Contextual suggested refinements when intent is ambiguous
        if (! $hasCategory) {
            if (collect($explicit)->contains(fn ($c) => $c['key'] === 'area' && $c['value'] === 'samal')) {
                $suggestions[] = ['key' => 'category', 'value' => 'beaches', 'label' => 'Beaches & Resorts'];
                $suggestions[] = ['key' => 'category', 'value' => 'dining', 'label' => 'Local Dining'];
                $suggestions[] = ['key' => 'category', 'value' => 'stays', 'label' => 'Overnight Stays'];
            } elseif (collect($soft)->contains(fn ($c) => $c['value'] === 'quiet')) {
                $suggestions[] = ['key' => 'category', 'value' => 'cafes', 'label' => 'Quiet Cafés'];
                $suggestions[] = ['key' => 'category', 'value' => 'nature', 'label' => 'Peaceful Nature'];
            } elseif (collect($soft)->contains(fn ($c) => $c['value'] === 'romantic')) {
                $suggestions[] = ['key' => 'category', 'value' => 'dining', 'label' => 'Romantic Dining'];
                $suggestions[] = ['key' => 'category', 'value' => 'stays', 'label' => 'Intimate Stays'];
            }
        }

        $hasUnsupportedHint = empty($explicit) && empty($soft) && empty($exclusions);

        return [
            'raw_query' => $rawQuery,
            'explicit' => $explicit,
            'soft' => $soft,
            'exclusions' => $exclusions,
            'suggestions' => $suggestions,
            'group_size' => $groupSize,
            'budget_detail' => $budgetDetail,
            'unspecified' => $unspecified,
            'is_ambiguous' => ! $hasCategory && (! empty($explicit) || ! empty($soft)),
            'has_unsupported_hint' => $hasUnsupportedHint,
        ];
    }
}
