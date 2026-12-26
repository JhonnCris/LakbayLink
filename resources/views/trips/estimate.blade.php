@if ($estimate['has_known_cost'])
    {{ \App\Domains\TripPlanning\TripBudgetCalculator::formatRange($estimate['total_min_centavos'], $estimate['total_max_centavos']) }}@if ($estimate['is_partial']) · {{ __('lakbay.trips.partial_cost') }}@endif
@else
    {{ __('lakbay.trips.cost_unknown') }}
@endif
