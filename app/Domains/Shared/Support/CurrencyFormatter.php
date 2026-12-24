<?php

namespace App\Domains\Shared\Support;

class CurrencyFormatter
{
    public static function phpRange(float $min, ?float $max = null, ?string $unit = null): string
    {
        $formatted = '₱'.number_format($min, 0);
        if ($max !== null && $max > $min) {
            $formatted .= '–₱'.number_format($max, 0);
        }

        return $unit ? "{$formatted} {$unit}" : $formatted;
    }
}
