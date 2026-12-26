<?php

namespace App\Domains\Destinations;

use App\Domains\Shared\Security\SafeUrlValidator;

final class ResearchWebsite
{
    public static function isGovernmentSource(string $url): bool
    {
        return str_ends_with(strtolower(rtrim((string) parse_url($url, PHP_URL_HOST), '.')), '.gov.ph');
    }

    public static function isOperatorCandidate(?string $url): bool
    {
        return $url && ! self::isGovernmentSource($url) && (new SafeUrlValidator)->isAllowed($url);
    }
}
