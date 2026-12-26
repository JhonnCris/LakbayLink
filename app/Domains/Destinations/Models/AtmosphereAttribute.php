<?php

namespace App\Domains\Destinations\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\Pivot;

/** @property-read Pivot|null $pivot */
class AtmosphereAttribute extends Model
{
    protected $fillable = ['slug', 'name'];
}
