<?php

namespace App\Domains\Destinations\Models;

use Illuminate\Database\Eloquent\Model;

class DestinationMedia extends Model
{
    protected $table = 'destination_media';

    protected $fillable = [
        'destination_id', 'media_license_id', 'file_path', 'alt_text',
        'caption', 'source_url', 'attribution', 'is_illustrative', 'is_primary', 'sort_order',
    ];

    protected $casts = [
        'is_illustrative' => 'boolean',
        'is_primary' => 'boolean',
    ];
}
