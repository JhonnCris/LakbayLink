<?php

namespace App\Domains\TripPlanning\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ItineraryDay extends Model
{
    public $timestamps = false;

    protected $fillable = ['itinerary_id', 'day_number', 'title', 'date'];

    protected $casts = ['date' => 'date'];

    /** @return BelongsTo<Itinerary, $this> */
    public function itinerary(): BelongsTo
    {
        return $this->belongsTo(Itinerary::class);
    }

    /** @return HasMany<ItineraryActivity, $this> */
    public function activities(): HasMany
    {
        return $this->hasMany(ItineraryActivity::class)->orderBy('sort_order')->orderBy('id');
    }
}
