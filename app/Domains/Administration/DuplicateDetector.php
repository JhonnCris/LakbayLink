<?php

namespace App\Domains\Administration;

use App\Domains\Destinations\Models\Destination;

/**
 * Transparent entity-resolution duplicate detector.
 * NEVER auto-merges separate branches solely by name.
 */
class DuplicateDetector
{
    /**
     * @return array<int, array{a_id: int, b_id: int, reason: string}>
     */
    public function detect(): array
    {
        $items = Destination::query()->select(['id', 'official_name', 'city_id', 'latitude', 'longitude', 'verification_status'])->get();
        $matches = [];
        $count = $items->count();

        for ($i = 0; $i < $count; $i++) {
            for ($j = $i + 1; $j < $count; $j++) {
                $a = $items[$i];
                $b = $items[$j];

                $normA = $this->normalizeName($a->official_name);
                $normB = $this->normalizeName($b->official_name);

                $sameNameSameCity = $normA !== '' && $normA === $normB && $a->city_id === $b->city_id;
                $veryCloseCoords = $a->hasUsableCoordinates() && $b->hasUsableCoordinates()
                    && abs($a->latitude - $b->latitude) < 0.0008
                    && abs($a->longitude - $b->longitude) < 0.0008;

                if ($sameNameSameCity) {
                    $matches[] = [
                        'a_id' => $a->id,
                        'b_id' => $b->id,
                        'reason' => 'Identical normalized name in the same city',
                    ];
                } elseif ($veryCloseCoords && similar_text($normA, $normB) / max(strlen($normA), strlen($normB), 1) > 0.6) {
                    $matches[] = [
                        'a_id' => $a->id,
                        'b_id' => $b->id,
                        'reason' => 'Similar name within ~100m coordinates',
                    ];
                }
            }
        }

        return $matches;
    }

    public function normalizeName(string $name): string
    {
        $clean = strtolower($name);
        $clean = preg_replace('/\((?:sample|demo|hidden)\)/i', '', $clean) ?? $clean;
        $clean = preg_replace('/[^a-z0-9]+/', ' ', $clean) ?? $clean;

        return trim($clean);
    }
}
