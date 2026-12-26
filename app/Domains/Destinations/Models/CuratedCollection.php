<?php

namespace App\Domains\Destinations\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class CuratedCollection extends Model
{
    protected $fillable = [
        'slug', 'title', 'kicker', 'summary', 'placement',
        'cover_image_path', 'cover_alt_text', 'is_illustrative_media',
        'target_query', 'target_category_slug', 'target_area_slug',
        'sort_order', 'is_published',
    ];

    protected $casts = [
        'is_illustrative_media' => 'boolean',
        'is_published' => 'boolean',
    ];

    /** @return BelongsToMany<Destination, $this> */
    public function destinations(): BelongsToMany
    {
        return $this->belongsToMany(Destination::class, 'curated_collection_destination')
            ->withPivot('sort_order')
            ->orderByPivot('sort_order');
    }

    public function getTargetUrlAttribute(): string
    {
        $params = [];
        if ($this->target_query) {
            $params['q'] = $this->target_query;
        }
        if ($this->target_category_slug) {
            $params['cat'] = $this->target_category_slug;
        }
        if ($this->target_area_slug) {
            $params['area'] = $this->target_area_slug;
        }

        return '/explore'.($params ? '?'.http_build_query($params) : '');
    }
}
