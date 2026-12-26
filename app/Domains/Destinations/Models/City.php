<?php

namespace App\Domains\Destinations\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class City extends Model
{
    protected $fillable = ['region_id', 'name', 'slug', 'center_latitude', 'center_longitude', 'is_active'];

    /** @return HasMany<Destination, $this> */
    public function destinations(): HasMany
    {
        return $this->hasMany(Destination::class);
    }
}
