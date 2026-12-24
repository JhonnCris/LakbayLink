<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Geography
        DB::table('countries')->updateOrInsert(
            ['iso_code' => 'PH'],
            ['name' => 'Philippines', 'default_currency_code' => 'PHP', 'default_timezone' => 'Asia/Manila', 'updated_at' => now(), 'created_at' => now()]
        );
        $countryId = DB::table('countries')->where('iso_code', 'PH')->value('id');

        DB::table('regions')->updateOrInsert(
            ['slug' => 'davao-region'],
            ['country_id' => $countryId, 'code' => 'PH-11', 'name' => 'Davao Region', 'is_active' => true, 'updated_at' => now(), 'created_at' => now()]
        );
        $regionId = DB::table('regions')->where('slug', 'davao-region')->value('id');

        foreach ([
            ['slug' => 'davao-city', 'name' => 'Davao City', 'center_latitude' => 7.0731, 'center_longitude' => 125.6128],
            ['slug' => 'samal-island', 'name' => 'Island Garden City of Samal', 'center_latitude' => 7.0786, 'center_longitude' => 125.7196],
        ] as $city) {
            DB::table('cities')->updateOrInsert(
                ['slug' => $city['slug']],
                array_merge($city, ['region_id' => $regionId, 'is_active' => true, 'updated_at' => now(), 'created_at' => now()])
            );
        }

        // All 8 required categories
        foreach ([
            ['slug' => 'dining', 'name' => 'Restaurants & dining', 'icon_name' => 'ph-fork-knife', 'sort_order' => 1],
            ['slug' => 'cafes', 'name' => 'Cafés & coffee shops', 'icon_name' => 'ph-coffee', 'sort_order' => 2],
            ['slug' => 'beaches', 'name' => 'Beaches & resorts', 'icon_name' => 'ph-waves', 'sort_order' => 3],
            ['slug' => 'hotels', 'name' => 'Hotels & accommodations', 'icon_name' => 'ph-buildings', 'sort_order' => 4],
            ['slug' => 'stays', 'name' => 'Staycations & retreats', 'icon_name' => 'ph-bed', 'sort_order' => 5],
            ['slug' => 'nature', 'name' => 'Nature & adventure', 'icon_name' => 'ph-tree', 'sort_order' => 6],
            ['slug' => 'culture', 'name' => 'Cultural & historical', 'icon_name' => 'ph-bank', 'sort_order' => 7],
            ['slug' => 'recreation', 'name' => 'Entertainment & recreation', 'icon_name' => 'ph-compass', 'sort_order' => 8],
        ] as $cat) {
            DB::table('destination_categories')->updateOrInsert(
                ['slug' => $cat['slug']],
                array_merge($cat, ['is_active' => true, 'updated_at' => now(), 'created_at' => now()])
            );
        }

        foreach ([
            ['code' => 'per_person', 'label' => 'per person'],
            ['code' => 'per_night', 'label' => 'per night'],
            ['code' => 'entrance_fee', 'label' => 'entrance fee'],
            ['code' => 'day_tour', 'label' => 'day tour'],
            ['code' => 'per_cottage', 'label' => 'per cottage'],
            ['code' => 'per_activity', 'label' => 'per activity'],
            ['code' => 'per_group', 'label' => 'per group'],
        ] as $unit) {
            DB::table('price_units')->updateOrInsert(['code' => $unit['code']], array_merge($unit, ['updated_at' => now(), 'created_at' => now()]));
        }

        foreach ([
            ['slug' => 'wifi', 'name' => 'Wi-Fi', 'group_name' => 'connectivity', 'icon_name' => 'ph-wifi-high'],
            ['slug' => 'outlets', 'name' => 'Power outlets', 'group_name' => 'work', 'icon_name' => 'ph-plug'],
            ['slug' => 'pool', 'name' => 'Swimming pool', 'group_name' => 'leisure', 'icon_name' => 'ph-swimming-pool'],
            ['slug' => 'parking', 'name' => 'Parking', 'group_name' => 'access', 'icon_name' => 'ph-car'],
            ['slug' => 'cottages', 'name' => 'Open cottages', 'group_name' => 'beach', 'icon_name' => 'ph-umbrella'],
            ['slug' => 'beachfront', 'name' => 'Beachfront access', 'group_name' => 'beach', 'icon_name' => 'ph-waves'],
            ['slug' => 'aircon', 'name' => 'Air-conditioned', 'group_name' => 'comfort', 'icon_name' => 'ph-wind'],
            ['slug' => 'accessible', 'name' => 'Step-free access', 'group_name' => 'accessibility', 'icon_name' => 'ph-wheelchair'],
        ] as $am) {
            DB::table('amenities')->updateOrInsert(['slug' => $am['slug']], array_merge($am, ['updated_at' => now(), 'created_at' => now()]));
        }

        foreach ([
            ['slug' => 'filipino', 'name' => 'Filipino'],
            ['slug' => 'mindanao-grill', 'name' => 'Mindanao Grill'],
            ['slug' => 'seafood', 'name' => 'Seafood'],
            ['slug' => 'specialty-coffee', 'name' => 'Specialty Coffee'],
            ['slug' => 'southern', 'name' => 'Southern & Heritage'],
        ] as $c) {
            DB::table('cuisines')->updateOrInsert(['slug' => $c['slug']], array_merge($c, ['updated_at' => now(), 'created_at' => now()]));
        }

        foreach ([
            ['slug' => 'quiet', 'name' => 'Quiet & uncrowded'],
            ['slug' => 'romantic', 'name' => 'Good for two'],
            ['slug' => 'family', 'name' => 'Family-friendly'],
            ['slug' => 'barkada', 'name' => 'Great for groups'],
            ['slug' => 'scenic', 'name' => 'Scenic views'],
        ] as $at) {
            DB::table('atmosphere_attributes')->updateOrInsert(['slug' => $at['slug']], array_merge($at, ['updated_at' => now(), 'created_at' => now()]));
        }

        foreach ([
            ['name' => 'traveler', 'label' => 'Traveler', 'description' => 'Standard authenticated user'],
            ['name' => 'verifier', 'label' => 'Information Verifier', 'description' => 'Reviews tourism sources and verification queue'],
            ['name' => 'admin', 'label' => 'Administrator', 'description' => 'Full administrative and publication access (MFA required)'],
        ] as $r) {
            DB::table('roles')->updateOrInsert(['name' => $r['name']], array_merge($r, ['updated_at' => now(), 'created_at' => now()]));
        }

        if (! app()->environment('production')) {
            $this->call(DemoCatalogSeeder::class);
        }
    }
}
