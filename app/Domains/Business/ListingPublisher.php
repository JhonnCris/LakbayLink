<?php

namespace App\Domains\Business;

use App\Domains\Administration\DuplicateDetector;
use App\Domains\Destinations\Models\Destination;
use App\Domains\Destinations\ResearchCity;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class ListingPublisher
{
    public function __construct(private readonly DuplicateDetector $duplicates) {}

    public static function photos(int $id): object
    {
        return DB::table('business_requests')->where('destination_id', $id)->where('status', 'approved')->whereNotNull('photo')->get(['id', 'proposal']);
    }

    public function identity(string $name): string
    {
        return $this->duplicates->normalizeName(Str::ascii($name)) ?: mb_strtolower(trim($name));
    }

    public function checkIdentity(array $data, ?Destination $place): int
    {
        $city = DB::table('cities')->where('slug', ResearchCity::fromAddress($data['address_line']))->where('is_active', true)->lockForUpdate()->first();
        if (! $city || ($place && $place->city_id !== $city->id)) {
            throw ValidationException::withMessages(['address_line' => __('business.scope')]);
        }
        $key = $this->identity($data['official_name']);
        $sameCity = Destination::where('city_id', $city->id)->where('is_sample_data', false)->where('id', '!=', $place?->id ?? 0)->pluck('official_name');
        if ($sameCity->contains(fn ($name) => $this->identity($name) === $key)) {
            throw ValidationException::withMessages(['official_name' => __('business.duplicate')]);
        }

        return $city->id;
    }

    public function apply(array $data, ?Destination $place, int $reviewer): Destination
    {
        $cityId = $this->checkIdentity($data, $place);
        abort_unless(DB::table('destination_categories')->where('id', $data['primary_category_id'])->where('is_active', true)->exists(), 409);
        $new = ! $place;
        $place ??= new Destination;
        $previous = $place->primary_category_id;
        if ($new) {
            $place->slug = substr(Str::slug($data['official_name']), 0, 155).'-'.Str::lower(Str::random(10));
            $place->city_id = $cityId;
            $place->publication_status = 'published';
            $place->published_at = now();
            $place->operating_status = 'open';
            $place->is_sample_data = false;
        }
        $place->fill(Arr::only($data, ['official_name', 'primary_category_id', 'address_line', 'description', 'contact_phone', 'contact_email', 'official_website_url', 'latitude', 'longitude']));
        $place->category_attributes = array_replace($place->category_attributes ?? [], Arr::only($data, ['services', 'social']));
        $place->verification_status = 'verified';
        $place->last_verified_at = now();
        $place->save();
        if ($previous && $previous != $place->primary_category_id) {
            $place->categories()->detach($previous);
        }
        $place->categories()->syncWithoutDetaching([$place->primary_category_id]);
        $target = ['destination_id' => $place->id];
        if (isset($data['replace_amenities']) || $new) {
            $place->amenities()->syncWithPivotValues($data['amenities'] ?? [], ['confirmation_status' => 'confirmed_yes', 'last_verified_at' => now()]);
        }
        foreach ($data['hours'] ?? [] as $day => $range) {
            if (! $range) {
                continue;
            }
            $times = str_contains($range, '-') ? explode('-', $range) : [null, null];
            DB::table('operating_hours')->updateOrInsert($target + ['day_of_week' => $day], ['opens_at' => $times[0], 'closes_at' => $times[1], 'is_closed' => $range === 'closed', 'is_24_hours' => $range === '24h', 'notes' => null]);
        }
        if (isset($data['price_min'])) {
            $rate = DB::table('destination_prices')->where($target)->orderBy('id')->first();
            $fields = ['price_unit_id' => $data['unit'], 'label' => $data['rate_label'], 'amount_min_php' => $data['price_min'], 'amount_max_php' => $data['price_max'] ?? null, 'is_estimated' => false, 'last_verified_at' => now(), 'updated_at' => now()];
            if ($rate) {
                DB::table('destination_prices')->where('id', $rate->id)->update($fields);
            } else {
                DB::table('destination_prices')->insert($target + $fields + ['created_at' => now()]);
            }
        }
        if ($new) {
            DB::table('publication_records')->insert($target + ['actor_id' => $reviewer, 'from_status' => 'draft', 'to_status' => 'published', 'reason' => 'Approved business registration', 'transitioned_at' => now()]);
        }

        return $place;
    }
}
