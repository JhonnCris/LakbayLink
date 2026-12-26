<?php

namespace App\Domains\Destinations;

use App\Domains\Destinations\Models\Destination;
use Illuminate\Support\Facades\DB;
use RuntimeException;

final class ReviewedPhotography
{
    private const LICENSES = [
        'https://creativecommons.org/licenses/by-sa/4.0/' => 'cc-by-sa-4.0',
        'https://creativecommons.org/licenses/by-sa/3.0/' => 'cc-by-sa-3.0',
        'https://creativecommons.org/licenses/by/4.0/' => 'cc-by-4.0',
        'https://creativecommons.org/licenses/by/2.0/' => 'cc-by-2.0',
    ];

    /** @return list<array<string, mixed>> */
    public function manifest(): array
    {
        $rows = json_decode(file_get_contents(resource_path('reviewed-photos.json')), true, flags: JSON_THROW_ON_ERROR);
        foreach (['file', 'source', 'original'] as $key) {
            if (count(array_unique(array_column($rows, $key))) !== count($rows)) {
                throw new RuntimeException('Missing or duplicate photograph identity.');
            }
        }

        return $rows;
    }

    /** Run inside the publication transaction with the destination row locked. */
    public function attach(Destination $destination): void
    {
        if ($destination->is_sample_data || $destination->publication_status !== 'published' || $destination->verification_status === 'disputed') {
            return;
        }
        foreach ($this->manifest() as $photo) {
            if ($photo['slug'] !== $destination->slug || $photo['name'] !== $destination->official_name || $photo['city'] !== $destination->city?->slug) {
                continue;
            }
            $code = self::LICENSES[$photo['license']] ?? null;
            if (! $code || ! preg_match('~^[a-z0-9-]+$~D', $photo['file'])
                || ! preg_match('~^https://commons\.wikimedia\.org/wiki/File:[^\s/]+$~D', $photo['source'])
                || blank($photo['author']) || blank($photo['alt'])) {
                throw new RuntimeException('Invalid reviewed photograph metadata.');
            }

            $base = 'images/destinations/'.$photo['file'];
            foreach (['cards', 'details'] as $size) {
                $file = public_path("$base.$size.webp");
                $info = is_file($file) ? getimagesize($file) : false;
                if (! $info || $info[2] !== IMAGETYPE_WEBP || $info[0] > 1600 || $info[1] > 3200 || filesize($file) > 2000000
                    || hash_file('sha256', $file) !== $photo['checks'][$size]) {
                    throw new RuntimeException('Reviewed photograph failed integrity check.');
                }
            }

            $path = $base.'.details.webp';
            $existing = DB::table('destination_media')->where('file_path', $path)->orWhere('source_url', $photo['source'])->get();
            if ($existing->isNotEmpty()) {
                $row = $existing->sole();
                if ($row->destination_id !== $destination->id || $row->file_path !== $path || $row->source_url !== $photo['source']) {
                    throw new RuntimeException('Photo already assigned to another record.');
                }

                continue;
            }
            DB::table('media_licenses')->insertOrIgnore([
                'code' => $code, 'name' => strtoupper(str_replace('cc-', 'CC ', $code)),
                'license_url' => $photo['license'], 'requires_attribution' => true,
                'created_at' => now(), 'updated_at' => now(),
            ]);
            $license = DB::table('media_licenses')->where('code', $code)->where('license_url', $photo['license'])->sole();
            $destination->media()->create([
                'media_license_id' => $license->id, 'file_path' => $path,
                'alt_text' => $photo['alt'], 'source_url' => $photo['source'],
                'attribution' => $photo['author'].' · Wikimedia Commons',
                'is_primary' => ! $destination->media()->where('is_primary', true)->exists(),
                'is_illustrative' => false, 'sort_order' => 10,
            ]);
        }
    }
}
