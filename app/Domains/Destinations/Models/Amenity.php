<?php

namespace App\Domains\Destinations\Models;

use Illuminate\Database\Eloquent\Model;

class Amenity extends Model
{
    protected $fillable = ['slug', 'name', 'group_name', 'icon_name'];
}
