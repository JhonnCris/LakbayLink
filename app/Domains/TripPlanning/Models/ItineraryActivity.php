<?php

namespace App\Domains\TripPlanning\Models;

use App\Domains\Destinations\Models\Destination;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ItineraryActivity extends Model
{
    protected $fillable = [
        'itinerary_day_id', 'destination_id', 'title', 'location_text',
        'start_time', 'duration_minutes', 'expense_category',
        'price_unit', 'unit_quantity', 'rooms_count',
        'estimated_cost_php', 'estimated_min_centavos', 'estimated_max_centavos',
        'cost_source', 'is_manual_override', 'is_custom', 'is_unscheduled',
        'price_snapshot_at', 'notes', 'sort_order',
    ];

    protected $casts = [
        'estimated_cost_php' => 'float',
        'estimated_min_centavos' => 'integer',
        'estimated_max_centavos' => 'integer',
        'is_manual_override' => 'boolean',
        'is_custom' => 'boolean',
        'is_unscheduled' => 'boolean',
        'price_snapshot_at' => 'datetime',
    ];

    /** @return BelongsTo<ItineraryDay, $this> */
    public function day(): BelongsTo
    {
        return $this->belongsTo(ItineraryDay::class, 'itinerary_day_id');
    }

    /** @return BelongsTo<Destination, $this> */
    public function destination(): BelongsTo
    {
        return $this->belongsTo(Destination::class);
    }
}
