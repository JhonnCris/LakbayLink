<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::connection()->getDriverName() !== 'pgsql') {
            return;
        }

        DB::statement('ALTER TABLE destinations ADD CONSTRAINT destinations_coordinate_pair CHECK (
            (latitude IS NULL AND longitude IS NULL) OR
            (latitude IS NOT NULL AND longitude IS NOT NULL AND latitude BETWEEN -90 AND 90 AND longitude BETWEEN -180 AND 180)
        )');
        DB::statement('ALTER TABLE destination_prices ADD CONSTRAINT destination_prices_php_range CHECK (
            amount_min_php BETWEEN 0 AND 99999999.99 AND
            (amount_max_php IS NULL OR amount_max_php BETWEEN amount_min_php AND 99999999.99)
        )');
    }

    public function down(): void
    {
        if (DB::connection()->getDriverName() !== 'pgsql') {
            return;
        }

        DB::statement('ALTER TABLE destination_prices DROP CONSTRAINT destination_prices_php_range');
        DB::statement('ALTER TABLE destinations DROP CONSTRAINT destinations_coordinate_pair');
    }
};
