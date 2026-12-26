<?php

namespace App\Domains\Recommendation;

use App\Domains\Destinations\Models\Destination;
use Illuminate\Support\Collection;

/**
 * Deterministic, Adaptive Weighted Content-Based Recommendation Engine.
 *
 * Implements the 12-stage modular pipeline:
 * 1. Interpreted & normalized preferences input
 * 2. Hard requirement enforcement (never mixes failures or unknown mandatory items into confirmed matches)
 * 3. Category-adaptive weighted scoring (normalized ONLY across applicable & specified dimensions)
 * 4. Separate bounded evidence confidence & quality signals score
 * 5. Deterministic tie-breaking + optional diversity for broad discovery
 * 6. Concise human-readable explanation + "Why this place?" breakdown
 */
class RecommendationEngine
{
    public function __construct(
        private readonly BudgetEvaluator $budgetEvaluator,
    ) {}

    /**
     * Rank a collection of PUBLISHED Destination models against interpreted intent and UI filters.
     *
     * @param  Collection<int, Destination>  $candidates
     * @param  array<string, mixed>  $intent
     * @param  array<string, mixed>  $uiOverrides
     * @return array{
     *     confirmed: Collection<int, Destination>,
     *     needs_confirmation: Collection<int, Destination>,
     *     profile_used: string,
     *     config_version: string,
     *     is_curated_fallback: bool
     * }
     */
    public function rank(Collection $candidates, array $intent, array $uiOverrides = []): array
    {
        $catSlug = (string) ($uiOverrides['cat'] ?? '');
        $areaSlug = (string) ($uiOverrides['area'] ?? '');
        $atmosphereSlug = (string) ($uiOverrides['atmosphere'] ?? '');
        $statusFilter = (string) ($uiOverrides['status'] ?? '');
        $amenitySlugs = array_values(array_filter(
            is_array($uiOverrides['amenities'] ?? null) ? $uiOverrides['amenities'] : []
        ));
        $dietaryReqs = [];
        $exclusions = $intent['exclusions'] ?? [];
        $groupSize = $intent['group_size'] ?? null;

        // Merge interpreted explicit requirements (UI overrides take precedence where provided)
        if ($catSlug === '') {
            $catItem = collect($intent['explicit'] ?? [])->firstWhere('key', 'category');
            if ($catItem) {
                $catSlug = (string) $catItem['value'];
            }
        }
        if ($areaSlug === '') {
            $areaItem = collect($intent['explicit'] ?? [])->firstWhere('key', 'area');
            if ($areaItem) {
                $areaSlug = (string) $areaItem['value'];
            }
        }

        $explicitBudget = null;
        if (isset($uiOverrides['budget']) && $uiOverrides['budget'] !== '' && is_numeric($uiOverrides['budget'])) {
            $explicitBudget = [
                'amount' => (float) $uiOverrides['budget'],
                'unit' => null,
                'is_total_group' => false,
            ];
        } elseif (! empty($intent['budget_detail'])) {
            $explicitBudget = $intent['budget_detail'];
        }

        foreach ($intent['explicit'] ?? [] as $ex) {
            if ($ex['key'] === 'amenity' && ! in_array($ex['value'], $amenitySlugs, true)) {
                $amenitySlugs[] = (string) $ex['value'];
            }
            if ($ex['key'] === 'dietary' && ! in_array($ex['value'], $dietaryReqs, true)) {
                $dietaryReqs[] = (string) $ex['value'];
            }
        }

        $softAffordable = collect($intent['soft'] ?? [])->contains(fn ($c) => $c['key'] === 'affordability');
        $softVibes = collect($intent['soft'] ?? [])->where('key', 'atmosphere')->pluck('value')->all();
        if ($atmosphereSlug !== '' && ! in_array($atmosphereSlug, $softVibes, true)) {
            $softVibes[] = $atmosphereSlug;
        }
        $softCuisines = collect($intent['soft'] ?? [])->where('key', 'cuisine')->pluck('value')->all();

        $profileKey = config("recommendation.category_profile_map.{$catSlug}", 'general');
        $weights = config("recommendation.profiles.{$profileKey}", config('recommendation.profiles.general'));
        $isCuratedFallback = $catSlug === '' && $areaSlug === '' && $explicitBudget === null
            && ! $softAffordable && empty($softVibes) && empty($amenitySlugs)
            && empty($dietaryReqs) && empty($exclusions) && empty($softCuisines);

        $confirmed = new Collection;
        $needsConfirmation = new Collection;

        $citySlugFilter = $areaSlug === 'samal' ? 'samal-island' : ($areaSlug === 'davao' ? 'davao-city' : $areaSlug);

        foreach ($candidates as $dest) {
            // Hard safety check: only published records may ever be scored
            if ($dest->publication_status !== 'published') {
                continue;
            }

            if ($statusFilter !== '' && $dest->operating_status !== $statusFilter) {
                continue;
            }

            // Hard Requirement 1: Category
            if ($catSlug !== '' && ! $dest->categories->contains('slug', $catSlug)) {
                continue;
            }

            // Hard Requirement 2: Location
            if ($citySlugFilter !== '' && $dest->city?->slug !== $citySlugFilter) {
                continue;
            }

            // Hard Requirement 3: Explicit Exclusions (e.g., no overnight stay)
            if (collect($exclusions)->contains(fn ($e) => $e['key'] === 'overnight')) {
                $attrs = is_array($dest->category_attributes) ? $dest->category_attributes : [];
                $isStayOnly = $dest->primaryCategory?->slug === 'stays' || $dest->primaryCategory?->slug === 'hotels';
                if ($isStayOnly && empty($attrs['day_trip'])) {
                    continue;
                }
            }

            // Hard Requirement 4: Budget Compatibility
            $primaryPrice = $dest->primary_price;
            $priceArray = $primaryPrice ? [
                'amount_min' => (float) $primaryPrice->amount_min_php,
                'amount_max' => $primaryPrice->amount_max_php !== null ? (float) $primaryPrice->amount_max_php : null,
                'unit_code' => $primaryPrice->unit?->code,
                'is_estimated' => (bool) $primaryPrice->is_estimated,
            ] : null;

            $budgetEval = $this->budgetEvaluator->evaluate(
                $priceArray,
                $explicitBudget,
                $softAffordable,
                $groupSize,
                $dest->primaryCategory?->slug ?? 'general'
            );

            $unconfirmedReasons = [];
            if ($explicitBudget !== null) {
                if (in_array($budgetEval['status'], ['mismatch', 'incompatible_unit'], true)) {
                    continue;
                }
                if ($budgetEval['status'] === 'unknown') {
                    $unconfirmedReasons[] = $budgetEval['note'] ?? 'Price requires confirmation';
                }
            }

            // Hard Requirement 5: Mandatory Amenities & Accessibility (ONLY confirmed_yes passes!)
            $failedAmenity = false;
            foreach ($amenitySlugs as $amSlug) {
                $pivot = $dest->amenities->firstWhere('slug', $amSlug)?->pivot;
                $conf = $pivot?->confirmation_status ?? 'unknown';
                if ($conf === 'confirmed_no') {
                    $failedAmenity = true;
                    break;
                }
                if ($conf !== 'confirmed_yes') {
                    $label = $amSlug === 'wifi' ? 'Wi-Fi' : ($amSlug === 'accessible' ? 'wheelchair/step-free access' : str_replace('_', ' ', $amSlug));
                    $unconfirmedReasons[] = "{$label} is not yet confirmed";
                }
            }
            if ($failedAmenity) {
                continue;
            }

            // Hard Requirement 6: Dietary Requirements (unknown goes to needs_confirmation)
            foreach ($dietaryReqs as $diet) {
                $attrs = is_array($dest->category_attributes) ? $dest->category_attributes : [];
                $dietNote = strtolower((string) ($attrs['dietary_options'] ?? ''));
                if ($dietNote === '' || str_contains($dietNote, 'unconfirmed')) {
                    $unconfirmedReasons[] = ucfirst($diet).' options are not yet confirmed';
                } elseif (! str_contains($dietNote, $diet)) {
                    $failedAmenity = true;
                    break;
                }
            }
            if ($failedAmenity) {
                continue;
            }

            // Compute normalized weighted score across ONLY applicable & specified dimensions
            $dimensions = [];
            $whyDetails = [];
            $shortReasons = [];

            if ($budgetEval['status'] !== 'not_applicable' && $budgetEval['score'] !== null) {
                $dimensions['budget'] = $budgetEval['score'];
                if ($budgetEval['note']) {
                    $whyDetails[] = ['dimension' => 'Budget', 'status' => $budgetEval['status'], 'detail' => $budgetEval['note']];
                    $shortReasons[] = lcfirst($budgetEval['note']);
                }
            }

            if ($catSlug !== '' || ! empty($softCuisines)) {
                $expScore = $catSlug !== '' ? 0.85 : 0.0;
                if (! empty($softCuisines)) {
                    $matchedCuisine = $dest->cuisines->contains(fn ($c) => in_array($c->slug, $softCuisines, true));
                    $expScore = $matchedCuisine ? 1.0 : ($catSlug !== '' ? 0.55 : 0.1);
                    if ($matchedCuisine) {
                        $shortReasons[] = 'serves '.implode(', ', $softCuisines);
                    }
                } elseif ($catSlug !== '' && $dest->primaryCategory?->slug === $catSlug) {
                    $expScore = 1.0;
                }
                $dimensions['experience'] = $expScore;
                $whyDetails[] = ['dimension' => 'Experience', 'status' => $expScore >= 0.8 ? 'confirmed_fit' : 'partial_fit', 'detail' => $dest->primaryCategory?->name ?? 'Matched category'];
            }

            if (! empty($softVibes)) {
                $matched = [];
                foreach ($softVibes as $vibe) {
                    $found = $dest->atmospheres->first(fn ($a) => $a->slug === $vibe && $a->pivot->confirmation_status === 'confirmed_yes');
                    if ($found) {
                        $matched[] = strtolower($found->name);
                    }
                }
                $vibeScore = count($matched) / count($softVibes);
                $dimensions['atmosphere'] = $vibeScore;
                if (! empty($matched)) {
                    $whyDetails[] = ['dimension' => 'Atmosphere', 'status' => 'confirmed_fit', 'detail' => 'Confirmed '.implode(', ', $matched)];
                    $shortReasons[] = $matched[0];
                } else {
                    $whyDetails[] = ['dimension' => 'Atmosphere', 'status' => 'unknown', 'detail' => 'Atmosphere preference not yet confirmed'];
                }
            }

            if ($citySlugFilter !== '') {
                $dimensions['location'] = 1.0;
                $whyDetails[] = ['dimension' => 'Location', 'status' => 'confirmed_fit', 'detail' => 'Located in '.$dest->city?->name];
                $shortReasons[] = 'in '.$dest->city?->name;
            }

            if (! empty($amenitySlugs)) {
                $confirmedCount = collect($amenitySlugs)->filter(fn ($s) => $dest->amenities->firstWhere('slug', $s)?->pivot?->confirmation_status === 'confirmed_yes')->count();
                $dimensions['amenities'] = $confirmedCount / count($amenitySlugs);
                if ($confirmedCount > 0) {
                    $labels = collect($amenitySlugs)->map(fn ($s) => $s === 'wifi' ? 'Wi-Fi' : str_replace('_', ' ', $s))->implode(', ');
                    $whyDetails[] = ['dimension' => 'Amenities', 'status' => $confirmedCount === count($amenitySlugs) ? 'confirmed_fit' : 'partial_fit', 'detail' => "Confirmed {$labels}"];
                    $shortReasons[] = "confirmed {$labels}";
                }
            }

            // Evidence Confidence (bounded 0.0 to 1.0, kept SEPARATE from relevance)
            $ev = config('recommendation.evidence');
            $evidenceConfidence = 0.0;
            if ($dest->primary_price !== null) {
                $evidenceConfidence += $ev['has_price'];
            }
            if (! empty($dest->description)) {
                $evidenceConfidence += $ev['has_description'];
            }
            if ($dest->hasUsableCoordinates()) {
                $evidenceConfidence += $ev['has_coordinates'];
            }
            if ($dest->amenities->isNotEmpty()) {
                $evidenceConfidence += $ev['has_amenities_recorded'];
            }
            if ($dest->atmospheres->isNotEmpty()) {
                $evidenceConfidence += $ev['has_atmospheres_recorded'];
            }
            if ($dest->verification_status === 'verified') {
                $evidenceConfidence += $ev['is_verified'];
            }
            $evidenceConfidence = round(min(1.0, $evidenceConfidence), 3);

            // Normalized weighted relevance (zero division-by-zero safe)
            $weightSum = 0.0;
            $weightedScore = 0.0;
            foreach ($dimensions as $dimKey => $dimScore) {
                $w = (float) ($weights[$dimKey] ?? 0);
                if ($w > 0) {
                    $weightSum += $w;
                    $weightedScore += $dimScore * $w;
                }
            }
            $relevanceScore = $weightSum > 0 ? round($weightedScore / $weightSum, 4) : 0.0;

            // Combined deterministic sort key: relevance dominates, evidence breaks ties
            $rankingScore = $isCuratedFallback
                ? $evidenceConfidence
                : round(($relevanceScore * 0.90) + ($evidenceConfidence * 0.10), 4);

            $explanation = ! empty($shortReasons)
                ? 'Good fit: '.implode(', ', array_slice(array_unique($shortReasons), 0, 3)).'.'
                : trim(($dest->primaryCategory?->name ?? 'Destination').' in '.($dest->city?->name ?? 'Davao Region').'.');

            $dest->setAttribute('recommendation_score', $rankingScore);
            $dest->setAttribute('relevance_score', $relevanceScore);
            $dest->setAttribute('evidence_confidence', $evidenceConfidence);
            $dest->setAttribute('match_explanation', $explanation);
            $dest->setAttribute('why_details', $whyDetails);
            $dest->setAttribute('unconfirmed_requirements', $unconfirmedReasons);

            if (! empty($unconfirmedReasons)) {
                $needsConfirmation->push($dest);
            } else {
                $confirmed->push($dest);
            }
        }

        // Deterministic sort with stable tie-breaking by official_name then id
        $sortFn = fn (Destination $a, Destination $b) => ($b->getAttribute('recommendation_score') <=> $a->getAttribute('recommendation_score'))
            ?: strcmp($a->official_name, $b->official_name)
            ?: ($a->id <=> $b->id);

        $confirmed = $confirmed->sort($sortFn)->values();
        $needsConfirmation = $needsConfirmation->sort($sortFn)->values();

        // Result diversity ONLY for broad/unspecified category searches
        if ($catSlug === '' && $confirmed->count() > 2) {
            $confirmed = $this->applyCategoryDiversity($confirmed);
        }

        return [
            'confirmed' => $confirmed,
            'needs_confirmation' => $needsConfirmation,
            'profile_used' => $profileKey,
            'config_version' => (string) config('recommendation.version', '3.0.0-provisional'),
            'is_curated_fallback' => $isCuratedFallback,
        ];
    }

    /**
     * Gentle round-robin diversity so broad searches do not cluster a single category at the top.
     *
     * @param  Collection<int, Destination>  $items
     * @return Collection<int, Destination>
     */
    private function applyCategoryDiversity(Collection $items): Collection
    {
        $buckets = $items->groupBy(fn (Destination $d) => $d->primaryCategory?->slug ?? 'other');
        $diversified = new Collection;
        $queues = $buckets->map(fn ($group) => $group->values()->all())->all();

        $added = true;
        while ($added) {
            $added = false;
            foreach ($queues as &$queue) {
                if (! empty($queue)) {
                    $diversified->push(array_shift($queue));
                    $added = true;
                }
            }
            unset($queue);
        }

        return $diversified;
    }
}
