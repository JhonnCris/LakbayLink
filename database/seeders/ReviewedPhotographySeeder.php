<?php

namespace Database\Seeders;

use App\Domains\Destinations\Models\Destination;
use App\Domains\Destinations\ReviewedPhotography;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

final class ReviewedPhotographySeeder extends Seeder
{
    public function run(ReviewedPhotography $photos): void
    {
        DB::transaction(function () use ($photos): void {
            Destination::published()->whereIn('slug', array_column($photos->manifest(), 'slug'))
                ->with('city')->orderBy('id')->lockForUpdate()->get()
                ->each(fn (Destination $place) => $photos->attach($place));
        });
    }
}
