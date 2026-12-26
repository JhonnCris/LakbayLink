<?php

namespace App\Domains\Destinations\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DestinationPrice extends Model
{
    protected $fillable = [
        'destination_id', 'price_unit_id', 'label',
        'amount_min_php', 'amount_max_php', 'is_estimated', 'last_verified_at',
    ];

    protected $casts = [
        'amount_min_php' => 'float',
        'amount_max_php' => 'float',
        'is_estimated' => 'boolean',
        'last_verified_at' => 'datetime',
    ];

    /** @return BelongsTo<PriceUnit, $this> */
    public function unit(): BelongsTo
    {
        return $this->belongsTo(PriceUnit::class, 'price_unit_id');
    }
}
