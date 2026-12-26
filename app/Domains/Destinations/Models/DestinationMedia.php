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

    public function displayUrl(bool $detail = false): string
    {
        if (! $detail && preg_match('~^images/destinations/[a-z0-9-]+\.details\.webp$~D', $this->file_path)) {
            return asset(str_replace('.details.webp', '.cards.webp', $this->file_path));
        }
        if (preg_match('~^images/destinations/[a-z0-9-]+\.jpg$~D', $this->file_path)) {
            $variant = substr($this->file_path, 0, -4).($detail ? '.details.webp' : '.cards.webp');
            if (is_file(public_path($variant))) {
                return asset($variant);
            }
        }

        return asset($this->file_path);
    }
}
