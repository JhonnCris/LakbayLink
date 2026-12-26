<?php

namespace App\Domains\Destinations\Models;

use App\Domains\Destinations\ResearchWebsite;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Destination extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'city_id', 'primary_category_id', 'official_name', 'slug',
        'summary', 'description', 'address_line', 'latitude', 'longitude',
        'contact_phone', 'contact_email', 'official_website_url', 'official_booking_url',
        'transportation_guidance', 'accessibility_notes', 'policies', 'category_attributes',
        'publication_status', 'verification_status', 'operating_status',
        'is_sample_data', 'last_verified_at', 'published_at',
    ];

    protected $casts = [
        'latitude' => 'float',
        'longitude' => 'float',
        'is_sample_data' => 'boolean',
        'category_attributes' => 'array',
        'last_verified_at' => 'datetime',
        'published_at' => 'datetime',
    ];

    public function scopePublished(Builder $query): Builder
    {
        $query->where('publication_status', 'published');

        // Isolate synthetic sample/demo records from normal browsing outside automated tests
        if (! app()->runningUnitTests() && ! config('app.include_sample_data', false)) {
            $query->where('is_sample_data', false);
        }

        return $query;
    }

    /** @return BelongsTo<City, $this> */
    public function city(): BelongsTo
    {
        return $this->belongsTo(City::class);
    }

    /** @return BelongsTo<DestinationCategory, $this> */
    public function primaryCategory(): BelongsTo
    {
        return $this->belongsTo(DestinationCategory::class, 'primary_category_id');
    }

    /** @return BelongsToMany<DestinationCategory, $this> */
    public function categories(): BelongsToMany
    {
        return $this->belongsToMany(
            DestinationCategory::class,
            'destination_category_assignments',
            'destination_id',
            'category_id'
        );
    }

    /** @return BelongsToMany<Amenity, $this> */
    public function amenities(): BelongsToMany
    {
        return $this->belongsToMany(Amenity::class, 'destination_amenities')
            ->withPivot(['confirmation_status', 'notes', 'last_verified_at']);
    }

    /** @return BelongsToMany<Cuisine, $this> */
    public function cuisines(): BelongsToMany
    {
        return $this->belongsToMany(Cuisine::class, 'destination_cuisines')
            ->withPivot(['confirmation_status']);
    }

    /** @return BelongsToMany<AtmosphereAttribute, $this> */
    public function atmospheres(): BelongsToMany
    {
        return $this->belongsToMany(
            AtmosphereAttribute::class,
            'destination_atmospheres',
            'destination_id',
            'atmosphere_attribute_id'
        )->withPivot(['confirmation_status']);
    }

    /** @return HasMany<DestinationPrice, $this> */
    public function prices(): HasMany
    {
        return $this->hasMany(DestinationPrice::class)->with('unit');
    }

    /** @return HasMany<DestinationMedia, $this> */
    public function media(): HasMany
    {
        return $this->hasMany(DestinationMedia::class)->orderByDesc('is_primary')->orderBy('sort_order');
    }

    /** @return HasMany<OperatingHour, $this> */
    public function operatingHours(): HasMany
    {
        return $this->hasMany(OperatingHour::class)->orderBy('day_of_week');
    }

    /** @return HasMany<VerificationRecord, $this> */
    public function verificationRecords(): HasMany
    {
        return $this->hasMany(VerificationRecord::class)->latest('reviewed_at');
    }

    public function getPrimaryImageAttribute(): ?string
    {
        $media = $this->media->first();

        return $media?->displayUrl();
    }

    public function getPrimaryPriceAttribute(): ?DestinationPrice
    {
        return $this->verification_status === 'disputed' ? null : $this->prices->first();
    }

    public function hasUsableCoordinates(): bool
    {
        return $this->verification_status !== 'disputed' && $this->latitude !== null && $this->longitude !== null;
    }

    public function getFormattedPriceAttribute(): string
    {
        $price = $this->primary_price;
        if (! $price) {
            return 'Price not yet confirmed';
        }

        $min = '₱'.number_format((float) $price->amount_min_php, 0);
        $range = ($price->amount_max_php && $price->amount_max_php > $price->amount_min_php)
            ? "{$min}–₱".number_format((float) $price->amount_max_php, 0)
            : $min;

        $unit = $price->unit?->label ?? '';
        $prefix = $price->is_estimated ? 'Est. ' : '';

        return trim("{$prefix}{$range} {$unit}");
    }

    public function getSafeWebsiteUrlAttribute(): ?string
    {
        $url = $this->official_website_url;

        return ResearchWebsite::isOperatorCandidate($url) ? $url : null;
    }
}
