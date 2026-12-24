<?php

namespace App\Domains\Shared\Support;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

class CurrencyFormatter
{
    public const SUPPORTED_CURRENCIES = ['PHP', 'USD', 'EUR', 'JPY', 'SGD'];

    public const CURRENCY_META = [
        'PHP' => ['symbol' => '₱', 'label' => 'Philippine Peso (PHP ₱)', 'decimals' => 0],
        'USD' => ['symbol' => '$', 'label' => 'US Dollar (USD $)', 'decimals' => 0],
        'EUR' => ['symbol' => '€', 'label' => 'Euro (EUR €)', 'decimals' => 0],
        'JPY' => ['symbol' => '¥', 'label' => 'Japanese Yen (JPY ¥)', 'decimals' => 0],
        'SGD' => ['symbol' => 'S$', 'label' => 'Singapore Dollar (SGD S$)', 'decimals' => 0],
    ];

    public static function phpRange(float $min, ?float $max = null, ?string $unit = null): string
    {
        $formatted = '₱'.number_format($min, 0);
        if ($max !== null && $max > $min) {
            $formatted .= '–₱'.number_format($max, 0);
        }

        return $unit ? "{$formatted} {$unit}" : $formatted;
    }

    /**
     * Fetch cached ECB/Frankfurter reference rates from PHP (no paid API, no fabricated fallback).
     *
     * @return array{rates: array<string, float>, date: string}|null
     */
    public static function referenceRates(): ?array
    {
        return Cache::remember('lakbay_fx_php_rates_v1', now()->addHours(12), function (): ?array {
            try {
                $response = Http::timeout(3)
                    ->acceptJson()
                    ->get('https://api.frankfurter.app/latest', [
                        'from' => 'PHP',
                        'to' => 'USD,EUR,JPY,SGD',
                    ]);

                if (! $response->successful()) {
                    return null;
                }

                $data = $response->json();
                if (! is_array($data) || empty($data['rates']) || ! is_array($data['rates'])) {
                    return null;
                }

                return [
                    'rates' => array_map('floatval', $data['rates']),
                    'date' => (string) ($data['date'] ?? now()->toDateString()),
                ];
            } catch (\Throwable) {
                return null;
            }
        });
    }

    /**
     * Format an estimated foreign currency equivalent alongside native PHP when live/cached rates exist.
     */
    public static function estimatedConversion(float $minPhp, ?float $maxPhp, string $currency): ?string
    {
        $currency = strtoupper($currency);
        if ($currency === 'PHP' || ! in_array($currency, self::SUPPORTED_CURRENCIES, true)) {
            return null;
        }

        $bundle = self::referenceRates();
        if ($bundle === null || ! isset($bundle['rates'][$currency])) {
            return null;
        }

        $rate = $bundle['rates'][$currency];
        $meta = self::CURRENCY_META[$currency];
        $sym = $meta['symbol'];
        $dec = $meta['decimals'];

        $minConv = number_format($minPhp * $rate, $dec);
        if ($maxPhp !== null && $maxPhp > $minPhp) {
            $maxConv = number_format($maxPhp * $rate, $dec);

            return "Est. ≈ {$sym}{$minConv}–{$sym}{$maxConv} (ECB {$bundle['date']})";
        }

        return "Est. ≈ {$sym}{$minConv} (ECB {$bundle['date']})";
    }
}
