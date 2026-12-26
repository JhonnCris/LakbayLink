<?php

namespace App\Domains\Destinations;

final class ResearchCity
{
    public static function fromAddress(string $address): ?string
    {
        $davao = preg_match('/\b(?:davao[ -]city|city of davao)\b/iu', $address);
        $samal = preg_match('/\b(?:samal|igacos|talikud|talicud)\b/iu', $address)
            && ! preg_match('/\b(?:bataan|samal road|samal street)\b/iu', $address);

        if ((bool) $davao === $samal) {
            return null;
        }

        return $samal ? 'samal-island' : 'davao-city';
    }
}
