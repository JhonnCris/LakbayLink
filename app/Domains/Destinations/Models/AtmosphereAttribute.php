<?php

namespace App\Domains\Destinations\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\Pivot;

/** @property-read (Pivot&object{confirmation_status: string})|null $pivot */
class AtmosphereAttribute extends Model
{
    protected $fillable = ['slug', 'name'];
}
