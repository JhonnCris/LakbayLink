<?php

namespace App\Domains\Destinations;

final class CatalogRanges
{
    public static function validPoint(mixed $latitude, mixed $longitude): bool
    {
        return is_numeric($latitude) && is_numeric($longitude)
            && abs((float) $latitude) <= 90 && abs((float) $longitude) <= 180;
    }

    public static function validPrices(mixed $prices): bool
    {
        if (! is_array($prices) || ! array_is_list($prices)) {
            return false;
        }
        foreach ($prices as $price) {
            $min = $price['min'] ?? null;
            $max = $price['max'] ?? $min;
            if (! is_numeric($min) || ! is_numeric($max)
                || $min < 0 || $max < $min || $max > 99999999.99
                || ($price['currency'] ?? 'PHP') !== 'PHP') {
                return false;
            }
        }

        return true;
    }
}
