<?php

namespace App\Domains\Destinations\Models;

use Illuminate\Database\Eloquent\Model;

class OperatingHour extends Model
{
    public $timestamps = false;

    protected $fillable = ['destination_id', 'day_of_week', 'opens_at', 'closes_at', 'is_closed', 'is_24_hours', 'notes'];

    protected $casts = [
        'is_closed' => 'boolean',
        'is_24_hours' => 'boolean',
    ];

    public function getDayNameAttribute(): string
    {
        return ['Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'][$this->day_of_week] ?? '';
    }
}
