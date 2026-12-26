<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class MuseumMediaSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function () {
            $venues = DB::table('destinations')->where('is_sample_data', false)->whereNull('deleted_at')
                ->where('city_id', DB::table('cities')->where('slug', 'davao-city')->value('id'));
            $museum = (clone $venues)->where('official_name', 'Museo Dabawenyo Event Center')
                ->where('address_line', 'like', '%Mabini%')->lockForUpdate()->sole();
            $national = (clone $venues)->where('slug', 'national-museum-of-the-philippines-davao-museo-dabawenyo-db8e8e')
                ->where('official_name', 'National Museum of the Philippines – Davao')->lockForUpdate()->sole();
            $license = DB::table('media_licenses')->where('code', 'cc-by-sa-4.0')->firstOrFail();
            $manifest = json_decode(file_get_contents(base_path('research/reports/commons-media-audit.json')), true, flags: JSON_THROW_ON_ERROR);
            foreach ([1 => '07', 2 => '19'] as $order => $number) {
                $path = "images/destinations/national-museum-davao-{$order}.jpg";
                $source = "https://commons.wikimedia.org/wiki/File:Museo_Dabawenyo,_Exhibits,_August_2026-_{$number}.jpg";
                $file = collect($manifest['files'])->where('file_path', $path)->where('source_url', $source)->sole();
                if ($file['code'] !== $license->code || sha1_file(public_path($path)) !== $file['sha1']) {
                    throw new \RuntimeException('Museum photo or license differs from the reviewed manifest.');
                }
                $existing = DB::table('destination_media')->where('file_path', $path)->lockForUpdate()->get();
                if ($existing->isNotEmpty()) {
                    $row = $existing->sole();
                    if (! in_array($row->destination_id, [$museum->id, $national->id], true) || $row->source_url !== $source) {
                        throw new \RuntimeException('Museum photo assignment needs review.');
                    }
                    if ($row->destination_id === $museum->id) {
                        continue;
                    }
                }
                DB::table('destination_media')->updateOrInsert(['file_path' => $path], [
                    'destination_id' => $museum->id,
                    'media_license_id' => $license->id,
                    'alt_text' => $order === 1 ? 'Exhibits inside Museo Dabawenyo' : 'Heritage display at Museo Dabawenyo',
                    'source_url' => $source,
                    'attribution' => $file['author'].' (Wikimedia Commons, CC BY-SA 4.0)',
                    'is_illustrative' => false,
                    'is_primary' => $order === 1,
                    'sort_order' => $order,
                    'updated_at' => now(),
                ]);
            }
        });
    }
}
