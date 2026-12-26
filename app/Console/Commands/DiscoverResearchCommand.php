<?php

namespace App\Console\Commands;

use App\Domains\Destinations\Models\Destination;
use Illuminate\Console\Command;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use RuntimeException;

class DiscoverResearchCommand extends Command
{
    protected $signature = 'lakbay:discover-research {city} {category}';

    protected $description = 'Preview Wikidata leads for manual review without importing or publishing them.';

    private const CITIES = ['davao-city' => 'Q1473', 'samal-island' => 'Q1020674'];

    private const TYPES = [
        'culture' => 'Q33506', 'hotels' => 'Q27686', 'cafes' => 'Q30022',
        'dining' => 'Q11707', 'beaches' => 'Q40080', 'nature' => 'Q34038',
        'recreation' => 'Q22698', 'stays' => 'Q654772',
    ];

    public function handle(): int
    {
        $city = $this->argument('city');
        $category = $this->argument('category');
        if (! config('services.wikidata.enabled') || ! isset(self::CITIES[$city], self::TYPES[$category])) {
            $this->error('Discovery disabled or unsupported city/category.');

            return self::FAILURE;
        }
        if (! Cache::add('research:wikidata:cooldown', true, 10)) {
            $this->error('Wikidata cooldown active. Try again later.');

            return self::FAILURE;
        }

        $query = sprintf('SELECT DISTINCT ?item ?name ?point ?image WHERE {
            ?item wdt:P131 wd:%s; wdt:P31 wd:%s; rdfs:label ?name.
            FILTER(LANG(?name)="en")
            OPTIONAL { ?item wdt:P625 ?point }
            OPTIONAL { ?item wdt:P18 ?image }
        } ORDER BY ?item LIMIT 50', self::CITIES[$city], self::TYPES[$category]);

        try {
            $rows = $this->fetch($query);
        } catch (ConnectionException|RuntimeException) {
            $this->error('Wikidata request failed. No catalog changes.');

            return self::FAILURE;
        }
        if ($rows === null) {
            $this->error('Unavailable or invalid Wikidata response. No catalog changes.');

            return self::FAILURE;
        }

        $citySuffix = $city === 'davao-city' ? '/-davao(-city)?$/' : '/-samal(-island)?$/';
        $matchKey = fn (string $name): string => preg_replace($citySuffix, '', Str::slug($name));
        $catalog = Destination::query()->where('is_sample_data', false)
            ->whereRelation('city', 'slug', $city)->pluck('official_name', 'id')
            ->mapToGroups(fn (string $name, int $id): array => [$matchKey($name) => $id]);
        $leads = [];
        foreach ($rows as $row) {
            $uri = $row['item']['value'] ?? null;
            $name = $row['name']['value'] ?? null;
            if (! is_string($uri) || ! preg_match('~^https?://www\.wikidata\.org/entity/(Q[1-9]\d*)$~D', $uri, $match)
                || ! is_string($name) || trim($name) === '' || mb_strlen($name) > 200) {
                $this->error('Invalid entity in Wikidata response.');

                return self::FAILURE;
            }

            $point = $row['point']['value'] ?? '';
            $coordinates = null;
            if (is_string($point) && preg_match('/^Point\((-?\d+(?:\.\d+)?) (-?\d+(?:\.\d+)?)\)$/D', $point, $parts)
                && abs((float) $parts[1]) <= 180 && abs((float) $parts[2]) <= 90) {
                $coordinates = ['lat' => (float) $parts[2], 'lng' => (float) $parts[1]];
            }
            $images = $leads[$match[1]]['photo_candidates'] ?? [];
            $image = $row['image']['value'] ?? null;
            if (is_string($image) && preg_match('~^https?://commons\.wikimedia\.org/wiki/Special:FilePath/([^/?#]+)$~D', $image, $file)) {
                $title = rawurldecode($file[1]);
                if (preg_match('~^[^/[:cntrl:]]{1,240}\.(?:jpe?g|png|webp)$~iuD', $title)) {
                    $images[] = 'https://commons.wikimedia.org/wiki/File:'.rawurlencode(str_replace(' ', '_', $title));
                }
            }
            $leads[$match[1]] = [
                'photo_candidates' => array_values(array_unique($images)),
                'name' => trim($name), 'coordinates' => $coordinates,
                'source' => 'https://www.wikidata.org/wiki/'.$match[1],
                'possible_matches' => $catalog->get($matchKey($name))?->all() ?? [],
            ];
        }

        $this->line(json_encode([
            'city' => $city, 'category' => $category, 'queried_at' => now()->toIso8601String(),
            'raw' => count($rows), 'unique' => count($leads),
            'matched' => count(array_filter($leads, fn (array $lead): bool => $lead['possible_matches'] !== [])),
            'leads' => $leads,
        ], JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES));

        return self::SUCCESS;
    }

    /** @return list<array<string, mixed>>|null */
    private function fetch(string $query): ?array
    {
        for ($attempt = 0; ; $attempt++) {
            $response = Http::withUserAgent('LakbayLinkResearch/1.0 (https://github.com/JhonnCris/LakbayLink)')
                ->accept('application/sparql-results+json')->connectTimeout(4)->timeout(12)
                ->withOptions(['allow_redirects' => false, 'stream' => true, 'read_timeout' => 5])
                ->get('https://query.wikidata.org/sparql', ['query' => $query, 'format' => 'json']);
            $stream = $response->toPsrResponse()->getBody();
            try {
                if (in_array($response->status(), [429, 503], true)) {
                    $retry = $response->header('Retry-After');
                    if ($retry !== '' || $attempt > 0) {
                        $delay = ctype_digit($retry) ? (int) $retry : (strtotime($retry) ?: time() + 60) - time();
                        Cache::put('research:wikidata:cooldown', true, max(10, min($delay, 86400)));

                        return null;
                    }
                    sleep(2);

                    continue;
                }
                if (! $response->ok()) {
                    return null;
                }
                $body = '';
                $deadline = microtime(true) + 8;
                while (true) {
                    $chunk = $stream->read(8192);
                    if (microtime(true) > $deadline || strlen($body) + strlen($chunk) > 262144) {
                        return null;
                    }
                    $body .= $chunk;
                    if ($stream->eof()) {
                        break;
                    }
                    if ($chunk === '') {
                        return null;
                    }
                }
                $rows = json_decode($body, true, 16)['results']['bindings'] ?? null;

                return is_array($rows) && array_is_list($rows) && count($rows) <= 50 ? $rows : null;
            } finally {
                $stream->close();
            }
        }

    }
}
