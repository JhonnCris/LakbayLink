<?php

namespace Database\Seeders;

use App\Domains\Destinations\Models\Destination;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class PearlFarmEvidenceSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function () {
            $place = Destination::where('slug', 'pearl-farm-beach-resort-a4c1d3')
                ->where('official_name', 'Pearl Farm Beach Resort')
                ->where('is_sample_data', false)->lockForUpdate()->sole();
            $notes = '2026-12-26 review. The saved pin differs by about 11 km from https://mapcarta.com/W32428159. The resort describes boat transfers at https://pearlfarmresort.com/experience/ but the stored day-tour prices and hours remain unconfirmed. Retain the source rows for review.';
            if ($place->verificationRecords()->where('evidence_notes', $notes)->exists()) {
                return;
            }
            if ((float) $place->latitude !== 7.104 || (float) $place->longitude !== 125.712) {
                throw new \RuntimeException('Coordinates changed since the review. Check current evidence.');
            }
            $place->update(['verification_status' => 'disputed']);
            DB::table('verification_records')->insert([
                'destination_id' => $place->id,
                'status' => 'disputed',
                'evidence_notes' => $notes,
                'reviewed_at' => now(),
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        });
    }
}
