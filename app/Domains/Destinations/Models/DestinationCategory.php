<?php

namespace App\Domains\Destinations\Models;

use Illuminate\Database\Eloquent\Model;

class DestinationCategory extends Model
{
    protected $fillable = ['slug', 'name', 'description', 'icon_name', 'sort_order', 'is_active'];
}
