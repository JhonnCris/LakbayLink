<?php

namespace App\Domains\Administration;

use App\Domains\Destinations\CatalogRanges;
use App\Domains\Destinations\Models\Destination;
use App\Domains\Destinations\ResearchCity;
use App\Domains\Shared\Security\SafeUrlValidator;
use App\Services\FirebasePush;
use Illuminate\Database\QueryException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

/**
 * Automated, SSRF-safe tourism data collection and normalization service.
 *
 * Supports structured extraction from permitted HTTP/HTTPS sources:
 * - JSON-LD (`application/ld+json` Schema.org LocalBusiness/Restaurant/Hotel/Cafe/TouristAttraction)
 * - JSON dataset arrays (authorized public JSON feeds)
 * - OpenGraph / HTML title & meta description fallback
 *
 * Every discovered record is staged into `source_observations` and enters
 * `destinations` ONLY as `draft` (never auto-published). Existing published
 * destinations are never silently overwritten — diffs create `proposed_updates`.
 */
class SourceCollectionService
{
    public function __construct(
        private readonly SafeUrlValidator $urlValidator,
        private readonly AuditLogger $audit,
    ) {}

    /**
     * Run collection for a single registered source.
     *
     * @param  string|null  $fixtureBody  Optional controlled fixture content for deterministic testing
     * @return array{job_id: int, status: string, discovered: int, extracted: int, proposed_updates: int, error: ?string}
     */
    public function collect(int $sourceId, ?string $fixtureBody = null, string $contentType = 'text/html', ?int $actorId = null, bool $existingOnly = false): array
    {
        $source = DB::table('information_sources')->where('id', $sourceId)->first();
        if (! $source || ! $source->is_active || empty($source->base_url)) {
            return ['job_id' => 0, 'status' => 'failed', 'discovered' => 0, 'extracted' => 0, 'proposed_updates' => 0, 'error' => 'An active source with a feed URL is required.'];
        }

        $jobId = DB::table('source_collection_jobs')->insertGetId([
            'information_source_id' => $source->id,
            'status' => 'running',
            'items_discovered' => 0,
            'items_extracted' => 0,
            'started_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        try {
            if ($fixtureBody === null) {
                $resolved = $this->urlValidator->resolveAndValidate((string) $source->base_url);
                if ($resolved === null) {
                    throw new \RuntimeException('Blocked unsafe source URL or resolved private IP (SSRF/DNS-rebinding policy).');
                }

                if (! defined('CURLOPT_RESOLVE') || ! extension_loaded('curl')) {
                    throw new \RuntimeException('Outbound collection requires ext-curl with CURLOPT_RESOLVE IP pinning (fail-closed SSRF policy).');
                }

                $pinIp = str_contains($resolved['ip'], ':') ? "[{$resolved['ip']}]" : $resolved['ip'];
                $maxBytes = 1_500_000;
                $response = Http::connectTimeout(5)
                    ->timeout(10)
                    ->withoutRedirecting()
                    ->withOptions([
                        'verify' => true,
                        'progress' => static function ($dlTotal, $dlNow) use ($maxBytes): void {
                            if ($dlNow > $maxBytes || $dlTotal > $maxBytes) {
                                throw new \RuntimeException('Source response exceeds 1.5 MB size limit during transfer.');
                            }
                        },
                        'curl' => [
                            \CURLOPT_RESOLVE => ["{$resolved['host']}:{$resolved['port']}:{$pinIp}"],
                        ],
                    ])
                    ->withHeaders([
                        'User-Agent' => 'LakbayLink-Bot/1.0 (+authorized tourism verification)',
                        'Accept' => 'application/ld+json, application/json, text/html;q=0.9',
                    ])
                    ->get((string) $source->base_url);

                if ($response->redirect()) {
                    throw new \RuntimeException('Redirects are disabled by SSRF policy.');
                }

                if (! $response->successful()) {
                    throw new \RuntimeException("Source returned HTTP {$response->status()}.");
                }

                $declaredLength = (int) $response->header('Content-Length');
                if ($declaredLength > $maxBytes) {
                    throw new \RuntimeException('Source response exceeds 1.5 MB size limit.');
                }

                $body = substr($response->body(), 0, $maxBytes); // cap at 1.5 MB
                $contentType = $response->header('Content-Type');
            } else {
                $body = substr($fixtureBody, 0, 1_500_000);
            }

            $records = $this->extractRecords($body, $contentType, (string) $source->base_url);

            return DB::transaction(fn () => $this->stageRecords($records, $source, $jobId, $actorId, $existingOnly));
        } catch (\Throwable $e) {
            $message = match (true) {
                $e instanceof \JsonException => 'Invalid JSON response.',
                $e instanceof QueryException => 'Database rejected the source batch.',
                $e instanceof ConnectionException => 'Could not connect to source.',
                default => 'Collection failed. Check feed permissions, format and response limits.',
            };
            DB::table('source_collection_jobs')->where('id', $jobId)->update([
                'status' => 'failed',
                'error_message' => $message,
                'finished_at' => now(),
                'updated_at' => now(),
            ]);

            $this->audit->log(
                'source.collection_failed',
                'information_source',
                (int) $source->id,
                ['job_id' => $jobId, 'error' => $message],
                null,
                $actorId,
                $actorId ? request()->attributes->get('admin_role', 'admin') : 'system'
            );

            return [
                'job_id' => $jobId,
                'status' => 'failed',
                'discovered' => 0,
                'extracted' => 0,
                'proposed_updates' => 0,
                'error' => $message,
            ];
        }
    }

    private function stageRecords(array $records, object $source, int $jobId, ?int $actorId, bool $existingOnly): array
    {
        $discovered = count($records);
        $extracted = 0;
        $proposedCount = 0;
        $cities = DB::table('cities')->pluck('id', 'slug');

        foreach ($records as $record) {
            $name = trim((string) ($record['name'] ?? ''));
            if ($name === '') {
                continue;
            }

            $locality = trim((string) ($record['city'] ?? ''));
            $address = trim((string) ($record['address'] ?? ''));
            $citySlug = ResearchCity::fromAddress($locality ?: $address);
            $addressCity = ResearchCity::fromAddress($address);
            $cityId = $cities[$citySlug] ?? null;
            if (($locality !== '' || $address !== '') && (! $cityId || ($addressCity && $citySlug !== $addressCity))) {
                continue;
            }

            $query = Destination::query()->whereRaw('LOWER(official_name) = ?', [mb_strtolower($name)]);
            if ($cityId) {
                $query->where('city_id', $cityId);
            }
            $matches = $query->limit(2)->get(['id', 'summary', 'address_line', 'contact_phone', 'official_website_url', 'publication_status']);
            if ($matches->count() > 1 || ($matches->isEmpty() && ! $cityId)) {
                continue;
            }
            $existing = $matches->first();
            if ($existingOnly) {
                $host = static fn (string $url): string => (string) preg_replace('/^www\./', '', strtolower((string) parse_url($url, PHP_URL_HOST)));
                $sourceHost = $host($source->base_url);
                if (! $existing || $existing->publication_status !== 'published' || $sourceHost === ''
                    || $sourceHost !== $host((string) $existing->official_website_url)
                    || $sourceHost !== $host((string) ($record['url'] ?? ''))
                    || ! str_starts_with((string) $record['url'], 'https://')
                    || empty($record['summary']) && empty($record['telephone']) && $address === '') {
                    continue;
                }
            }

            $obsId = DB::table('source_observations')->insertGetId([
                'information_source_id' => $source->id,
                'destination_id' => $existing?->id,
                'source_url' => (string) ($record['url'] ?? $source->base_url),
                'extracted_payload' => json_encode($record),
                'retrieved_at' => now(),
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            if ($existing) {
                // Create reviewable proposed updates instead of silently overwriting verified data
                foreach ([
                    'summary' => 'summary',
                    'address' => 'address_line',
                    'telephone' => 'contact_phone',
                    'url' => 'official_website_url',
                ] as $srcKey => $destCol) {
                    $proposed = isset($record[$srcKey]) ? trim((string) $record[$srcKey]) : '';
                    $current = trim((string) ($existing->{$destCol} ?? ''));
                    if ($proposed !== '' && $proposed !== $current) {
                        $pending = DB::table('proposed_updates as p')
                            ->select('p.destination_id')
                            ->join('source_observations as o', 'o.id', '=', 'p.source_observation_id')
                            ->where('o.information_source_id', $source->id)
                            ->where('p.destination_id', $existing->id)
                            ->where('p.field_name', $destCol)
                            ->where('p.current_value', $current !== '' ? $current : null)
                            ->where('p.proposed_value', $proposed)
                            ->where('p.status', 'pending')
                            ->exists();
                        if ($pending) {
                            continue;
                        }

                        DB::table('proposed_updates')->insert([
                            'destination_id' => $existing->id,
                            'source_observation_id' => $obsId,
                            'field_name' => $destCol,
                            'current_value' => $current !== '' ? $current : null,
                            'proposed_value' => $proposed,
                            'created_at' => now(),
                            'updated_at' => now(),
                        ]);
                        $proposedCount++;
                    }
                }
                $extracted++;

                continue;
            }

            $validPoint = CatalogRanges::validPoint($record['lat'] ?? null, $record['lng'] ?? null);
            $categoryId = $this->resolveCategoryId((string) ($record['type'] ?? ''));
            $slug = Str::slug($name).'-'.substr(md5($name.($record['url'] ?? '')), 0, 6);

            // Ensure newly collected destinations ALWAYS enter as `draft` (never auto-published)
            $dest = Destination::create([
                'city_id' => $cityId,
                'primary_category_id' => $categoryId,
                'official_name' => Str::limit($name, 180, ''),
                'slug' => $slug,
                'summary' => ! empty($record['summary']) ? Str::limit(strip_tags((string) $record['summary']), 300) : null,
                'address_line' => ! empty($record['address']) ? Str::limit(strip_tags((string) $record['address']), 255) : null,
                'latitude' => $validPoint ? (float) $record['lat'] : null,
                'longitude' => $validPoint ? (float) $record['lng'] : null,
                'contact_phone' => ! empty($record['telephone']) ? Str::limit(strip_tags((string) $record['telephone']), 64) : null,
                'official_website_url' => (! empty($record['url']) && $this->urlValidator->isAllowed((string) $record['url'])) ? (string) $record['url'] : null,
                'publication_status' => 'draft',
                'verification_status' => 'unverified',
                'operating_status' => 'unconfirmed',
                'is_sample_data' => false,
            ]);

            DB::table('destination_category_assignments')->insertOrIgnore([
                'destination_id' => $dest->id,
                'category_id' => $categoryId,
            ]);

            DB::table('source_observations')->where('id', $obsId)->update([
                'destination_id' => $dest->id,
                'updated_at' => now(),
            ]);

            $extracted++;
        }

        if ($existingOnly && $extracted === 0) {
            throw new \RuntimeException('No eligible operator evidence.');
        }

        if ($proposedCount > 0 || (! $existingOnly && $extracted > 0)) {
            FirebasePush::staff(true);
        }
        DB::table('source_collection_jobs')->where('id', $jobId)->update([
            'status' => 'completed',
            'items_discovered' => $discovered,
            'items_extracted' => $extracted,
            'finished_at' => now(),
            'updated_at' => now(),
        ]);

        $this->audit->log(
            'source.collected',
            'information_source',
            (int) $source->id,
            ['job_id' => $jobId, 'discovered' => $discovered, 'extracted' => $extracted, 'proposed_updates' => $proposedCount],
            null,
            $actorId,
            $actorId ? request()->attributes->get('admin_role', 'admin') : 'system'
        );

        return [
            'job_id' => $jobId,
            'status' => 'completed',
            'discovered' => $discovered,
            'extracted' => $extracted,
            'proposed_updates' => $proposedCount,
            'error' => null,
        ];
    }

    /**
     * Extract normalized records from JSON feed, JSON-LD scripts, or HTML meta tags.
     *
     * @return array<int, array<string, mixed>>
     */
    public function extractRecords(string $body, string $contentType, string $fallbackUrl): array
    {
        $records = [];

        if (str_contains(strtolower($contentType), 'application/json')) {
            $decoded = json_decode($body, true, 512, JSON_THROW_ON_ERROR);
            if (is_array($decoded)) {
                $list = isset($decoded[0]) ? $decoded : ($decoded['items'] ?? $decoded['places'] ?? [$decoded]);
                foreach ($list as $item) {
                    if (is_array($item) && ! empty($item['name'])) {
                        $records[] = $this->normalizeSchemaItem($item, $fallbackUrl);
                    }
                }
            }

            return $records;
        }

        // JSON-LD extraction from HTML
        if (preg_match_all('#<script[^>]+type=["\']application/ld\+json["\'][^>]*>(.*?)</script>#is', $body, $matches)) {
            foreach ($matches[1] as $jsonRaw) {
                $decoded = json_decode(trim($jsonRaw), true);
                if (! is_array($decoded)) {
                    continue;
                }
                $nodes = isset($decoded['@graph']) && is_array($decoded['@graph'])
                    ? $decoded['@graph']
                    : (isset($decoded[0]) ? $decoded : [$decoded]);

                foreach ($nodes as $node) {
                    if (! is_array($node) || empty($node['name'])) {
                        continue;
                    }
                    $schemaType = strtolower((string) (is_array($node['@type'] ?? null) ? implode(',', $node['@type']) : ($node['@type'] ?? '')));
                    if (in_array($schemaType, ['website', 'webpage', 'organization', 'breadcrumblist', 'searchaction', 'imageobject', 'person', 'collectionpage', 'itemlist'], true)) {
                        continue;
                    }
                    $records[] = $this->normalizeSchemaItem($node, $fallbackUrl);
                }
            }
        }

        if (! empty($records)) {
            return $records;
        }

        // Minimal HTML fallback (title + meta description)
        $name = '';
        if (preg_match('#<title[^>]*>(.*?)</title>#is', $body, $tm)) {
            $name = trim(html_entity_decode(strip_tags($tm[1]), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
        }
        $summary = '';
        if (preg_match('#<meta[^>]+name=["\']description["\'][^>]+content=["\'](.*?)["\']#is', $body, $dm)) {
            $summary = trim(html_entity_decode(strip_tags($dm[1]), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
        }

        if ($name !== '') {
            $lowerName = strtolower($name);
            $isGenericPortal = false;
            foreach (['official website', 'tourism website', 'tourism office', 'home page', 'welcome to', 'government portal', 'official portal'] as $noise) {
                if (str_contains($lowerName, $noise)) {
                    $isGenericPortal = true;
                    break;
                }
            }
            if (! $isGenericPortal) {
                $metadata = [];
                preg_match('~<meta\s+[^>]*(?:name|property)=["\']og:image["\'][^>]*content=["\']([^"\']+)["\']~i', $body, $metadata);
                $records[] = [
                    'photo_candidates' => $this->photoCandidates($metadata[1] ?? []),
                    'name' => $name,
                    'summary' => $summary,
                    'url' => $fallbackUrl,
                    'type' => 'TouristAttraction',
                ];
            }
        }

        return $records;
    }

    /**
     * @param  array<string, mixed>  $item
     * @return array<string, mixed>
     */
    private function normalizeSchemaItem(array $item, string $fallbackUrl): array
    {
        $address = '';
        $city = '';
        if (is_array($item['address'] ?? null)) {
            $city = (string) ($item['address']['addressLocality'] ?? '');
            $address = trim(implode(', ', array_filter([
                $item['address']['streetAddress'] ?? null,
                $city,
                $item['address']['addressRegion'] ?? null,
            ])));
        } elseif (is_string($item['address'] ?? null)) {
            $address = $item['address'];
        }

        $geo = is_array($item['geo'] ?? null) ? $item['geo'] : [];

        return [
            'photo_candidates' => $this->photoCandidates($item['image'] ?? []),
            'name' => strip_tags((string) $item['name']),
            'type' => (string) ($item['@type'] ?? $item['type'] ?? ''),
            'summary' => isset($item['description']) ? strip_tags((string) $item['description']) : null,
            'address' => $address !== '' ? $address : null,
            'city' => $city !== '' ? $city : ($item['city'] ?? null),
            'telephone' => isset($item['telephone']) ? strip_tags((string) $item['telephone']) : null,
            'url' => isset($item['url']) && is_string($item['url']) ? $item['url'] : null,
            'lat' => $geo['latitude'] ?? $item['lat'] ?? null,
            'lng' => $geo['longitude'] ?? $item['lng'] ?? null,
        ];
    }

    /** Source claims only. No remote images are requested or displayed here.
     * @return list<array{url: string, author: ?string, license: ?string}>
     */
    private function photoCandidates(mixed $input): array
    {
        $images = is_array($input) && array_is_list($input) ? $input : [$input];
        $claims = [];
        foreach (array_slice($images, 0, 10) as $image) {
            $data = is_array($image) ? $image : ['url' => $image];
            $url = $data['contentUrl'] ?? $data['url'] ?? null;
            if (! is_string($url) || ! str_starts_with($url, 'https://') || strlen($url) > 1024
                || strpbrk($url, '?#') !== false || parse_url($url, PHP_URL_USER) !== null || ! $this->urlValidator->isAllowed($url)) {
                continue;
            }
            $author = $data['creator'] ?? $data['author'] ?? $data['creditText'] ?? null;
            if (is_array($author)) {
                $author = $author['name'] ?? null;
            }
            $license = $data['license'] ?? null;
            $claims[$url] = [
                'url' => $url,
                'author' => is_string($author) ? Str::limit(strip_tags($author), 150) : null,
                'license' => is_string($license) && preg_match('~^https://creativecommons\.org/(licenses|publicdomain)/[a-z-]+/[0-9.]+/$~D', $license) ? $license : null,
            ];
        }

        return array_values($claims);
    }

    private function resolveCategoryId(string $typeHint): int
    {
        $lower = strtolower($typeHint);
        $slug = match (true) {
            str_contains($lower, 'cafe'), str_contains($lower, 'coffee') => 'cafes',
            str_contains($lower, 'restaurant'), str_contains($lower, 'food'), str_contains($lower, 'dining') => 'dining',
            str_contains($lower, 'beach'), str_contains($lower, 'resort') => 'beaches',
            str_contains($lower, 'hotel'), str_contains($lower, 'lodging') => 'hotels',
            str_contains($lower, 'park'), str_contains($lower, 'nature') => 'nature',
            str_contains($lower, 'museum'), str_contains($lower, 'heritage'), str_contains($lower, 'culture') => 'culture',
            default => 'recreation',
        };

        return (int) DB::table('destination_categories')->where('slug', $slug)->value('id')
            ?: (int) DB::table('destination_categories')->value('id');
    }
}
