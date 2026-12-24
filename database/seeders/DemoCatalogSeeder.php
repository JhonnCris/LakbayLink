<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Repeatable DEMONSTRATION dataset covering all 8 categories across Davao City & Samal Island.
 * Every record is explicitly flagged `is_sample_data = true` and uses licensed illustrative imagery.
 */
class DemoCatalogSeeder extends Seeder
{
    public function run(): void
    {
        $davaoId = DB::table('cities')->where('slug', 'davao-city')->value('id');
        $samalId = DB::table('cities')->where('slug', 'samal-island')->value('id');
        $cats = DB::table('destination_categories')->pluck('id', 'slug');
        $units = DB::table('price_units')->pluck('id', 'code');
        $amenities = DB::table('amenities')->pluck('id', 'slug');
        $atmospheres = DB::table('atmosphere_attributes')->pluck('id', 'slug');
        $cuisines = DB::table('cuisines')->pluck('id', 'slug');

        $licenseId = DB::table('media_licenses')->updateOrInsert(
            ['code' => 'unsplash-illustrative'],
            [
                'name' => 'Unsplash License (Illustrative Prototype Only)',
                'license_url' => 'https://unsplash.com/license',
                'requires_attribution' => false,
                'updated_at' => now(),
                'created_at' => now(),
            ]
        );
        $licenseId = DB::table('media_licenses')->where('code', 'unsplash-illustrative')->value('id');

        $records = [
            [
                'slug' => 'kapewenos-roastery-demo',
                'official_name' => 'Kapeweños Roastery (Sample)',
                'city_id' => $davaoId,
                'primary' => 'cafes',
                'extra_cats' => [],
                'summary' => 'Single-origin Mindanao pour-overs with calm weekday seating and fiber Wi-Fi.',
                'description' => 'Demonstration record representing a specialty café suitable for quiet studying, reading, or remote work in Obrero, Davao City.',
                'address_line' => 'Obrero District, Davao City',
                'lat' => 7.0842, 'lng' => 125.6131,
                'price' => ['unit' => 'per_person', 'min' => 180, 'max' => 380, 'label' => 'Drinks & light bites'],
                'image' => 'images/illustrative/cafe-interior.jpg',
                'gallery' => ['images/illustrative/cafe-interior.jpg', 'images/illustrative/study-cafe.jpg'],
                'amenities' => ['wifi' => 'confirmed_yes', 'outlets' => 'confirmed_yes', 'aircon' => 'confirmed_yes', 'parking' => 'unknown'],
                'atmospheres' => ['quiet' => 'confirmed_yes', 'romantic' => 'unknown'],
                'cuisines' => ['specialty-coffee'],
                'transport' => 'Short ride from Poblacion via J.P. Laurel Avenue.',
                'policies' => 'Sample policy: Cash and e-wallet accepted; quiet seating near wall booths.',
                'attrs' => ['noise_level' => 'Low', 'work_friendly' => 'Confirmed', 'reservations' => 'Not required'],
                'status' => 'published',
            ],
            [
                'slug' => 'tolas-backyard-cafe-demo',
                'official_name' => "Tola's Backyard Café (Sample)",
                'city_id' => $davaoId,
                'primary' => 'cafes',
                'extra_cats' => ['dining'],
                'summary' => 'Garden-courtyard café favored for quiet mornings, affordable coffee, and study tables.',
                'description' => 'Demonstration record illustrating an affordable neighborhood café with outdoor shade and indoor Wi-Fi seating.',
                'address_line' => 'Matina, Davao City',
                'lat' => 7.0568, 'lng' => 125.5887,
                'price' => ['unit' => 'per_person', 'min' => 140, 'max' => 320, 'label' => 'Estimated spend'],
                'image' => 'images/illustrative/study-cafe.jpg',
                'gallery' => ['images/illustrative/study-cafe.jpg', 'images/illustrative/cafe-interior.jpg'],
                'amenities' => ['wifi' => 'confirmed_yes', 'outlets' => 'confirmed_yes', 'parking' => 'confirmed_no'],
                'atmospheres' => ['quiet' => 'confirmed_yes', 'family' => 'confirmed_yes'],
                'cuisines' => ['specialty-coffee', 'filipino'],
                'transport' => 'Accessible via Matina jeepney routes or ride-hailing.',
                'policies' => 'Sample policy: Wi-Fi voucher provided per beverage order.',
                'attrs' => ['noise_level' => 'Low to moderate', 'work_friendly' => 'Confirmed', 'dietary_options' => 'Plant-milk options unconfirmed'],
                'status' => 'published',
            ],
            [
                'slug' => 'huckleberry-heritage-dining-demo',
                'official_name' => 'Huckleberry Southern Kitchen (Sample)',
                'city_id' => $davaoId,
                'primary' => 'dining',
                'extra_cats' => ['culture'],
                'summary' => 'Restored heritage house offering intimate evening dining and craft beverages.',
                'description' => 'Demonstration record for a romantic dining experience in downtown Davao City.',
                'address_line' => 'J. Camus St, Downtown Davao City',
                'lat' => 7.0684, 'lng' => 125.6052,
                'price' => ['unit' => 'per_person', 'min' => 450, 'max' => 950, 'label' => 'Estimated dinner spend'],
                'image' => 'images/illustrative/dining-evening.jpg',
                'gallery' => ['images/illustrative/dining-evening.jpg', 'images/illustrative/local-flavors.jpg'],
                'amenities' => ['aircon' => 'confirmed_yes', 'accessible' => 'unknown', 'parking' => 'confirmed_yes'],
                'atmospheres' => ['romantic' => 'confirmed_yes', 'scenic' => 'confirmed_yes'],
                'cuisines' => ['southern'],
                'transport' => 'Walking distance from People’s Park in Poblacion.',
                'policies' => 'Sample policy: Evening reservations recommended on weekends.',
                'attrs' => ['reservations' => 'Recommended', 'group_suitability' => 'Couples & small groups', 'payment_methods' => 'Cash & card'],
                'status' => 'published',
            ],
            [
                'slug' => 'babak-pier-seafood-grill-demo',
                'official_name' => 'Babak Pier Seafood Grill (Sample)',
                'city_id' => $samalId,
                'primary' => 'dining',
                'extra_cats' => [],
                'summary' => 'Open-air coastal eatery near Babak Wharf serving grilled fish and budget-friendly meals.',
                'description' => 'Demonstration record for affordable local seafood dining on Samal Island.',
                'address_line' => 'Babak District, Samal Island',
                'lat' => 7.1292, 'lng' => 125.6761,
                'price' => ['unit' => 'per_person', 'min' => 180, 'max' => 420, 'label' => 'Meal per person'],
                'image' => 'images/illustrative/local-flavors.jpg',
                'gallery' => ['images/illustrative/local-flavors.jpg'],
                'amenities' => ['accessible' => 'confirmed_yes', 'aircon' => 'confirmed_no'],
                'atmospheres' => ['family' => 'confirmed_yes', 'barkada' => 'confirmed_yes'],
                'cuisines' => ['seafood', 'mindanao-grill', 'filipino'],
                'transport' => '5-minute walk from Babak Ferry Terminal after the Sasa Wharf barge crossing.',
                'policies' => 'Sample policy: Cash and GCash accepted.',
                'attrs' => ['reservations' => 'Walk-in', 'group_suitability' => 'Families & groups'],
                'status' => 'published',
            ],
            [
                'slug' => 'bluejaz-beach-resort-demo',
                'official_name' => 'Bluejaz Beach Resort (Sample)',
                'city_id' => $samalId,
                'primary' => 'beaches',
                'extra_cats' => ['recreation'],
                'summary' => 'Accessible Samal day-trip beach resort with open cottages and shallow coastal waters.',
                'description' => 'Demonstration record showing an affordable day-trip beach experience near Babak Wharf.',
                'address_line' => 'Babak, Samal Island',
                'lat' => 7.1244, 'lng' => 125.6725,
                'price' => ['unit' => 'entrance_fee', 'min' => 200, 'max' => 450, 'label' => 'Day-trip entrance'],
                'image' => 'images/illustrative/beach-daytrip.jpg',
                'gallery' => ['images/illustrative/beach-daytrip.jpg', 'images/illustrative/samal-coast.jpg'],
                'amenities' => ['pool' => 'confirmed_yes', 'cottages' => 'confirmed_yes', 'beachfront' => 'confirmed_yes'],
                'atmospheres' => ['family' => 'confirmed_yes', 'barkada' => 'confirmed_yes'],
                'cuisines' => [],
                'transport' => '15-minute ferry from Sasa Wharf to Babak, then 10-minute local tricycle.',
                'policies' => 'Sample policy: Day-trip cottages available on arrival; check corkage rules.',
                'attrs' => ['day_trip' => 'Yes', 'overnight' => 'Available', 'cottage_note' => 'Separate cottage fee applies'],
                'status' => 'published',
            ],
            [
                'slug' => 'pearl-farm-cove-demo',
                'official_name' => 'Pearl Farm Beach Resort (Sample)',
                'city_id' => $samalId,
                'primary' => 'beaches',
                'extra_cats' => ['stays'],
                'summary' => 'Quiet Samal cove resort with white-sand shoreline, stilt villas, and marine sanctuary access.',
                'description' => 'Demonstration record representing a serene coastal resort suitable for both day tours and overnight stays.',
                'address_line' => 'Kaputian District, Samal Island',
                'lat' => 6.9765, 'lng' => 125.7069,
                'price' => ['unit' => 'day_tour', 'min' => 2500, 'max' => 4500, 'label' => 'Day tour estimate'],
                'image' => 'images/illustrative/samal-coast.jpg',
                'gallery' => ['images/illustrative/samal-coast.jpg', 'images/illustrative/coastal-stay.jpg'],
                'amenities' => ['pool' => 'confirmed_yes', 'beachfront' => 'confirmed_yes', 'wifi' => 'confirmed_yes'],
                'atmospheres' => ['quiet' => 'confirmed_yes', 'romantic' => 'confirmed_yes', 'scenic' => 'confirmed_yes'],
                'cuisines' => ['seafood'],
                'transport' => 'Scheduled boat transfer from Davao Marina Wharf (Lanang).',
                'policies' => 'Sample policy: Advance reservation required for boat boarding.',
                'attrs' => ['day_trip' => 'By reservation', 'overnight' => 'Yes', 'swimming' => 'Calm sheltered cove'],
                'status' => 'published',
            ],
            [
                'slug' => 'villa-amparo-samal-demo',
                'official_name' => 'Villa Amparo Garden Beach (Sample)',
                'city_id' => $samalId,
                'primary' => 'stays',
                'extra_cats' => ['beaches'],
                'summary' => 'Intimate garden cottages with quiet beachfront mornings and swimming pool access.',
                'description' => 'Demonstration record illustrating a private weekend staycation on Samal Island.',
                'address_line' => 'Peñaplata, Samal Island',
                'lat' => 7.0631, 'lng' => 125.7145,
                'price' => ['unit' => 'per_night', 'min' => 1800, 'max' => 4200, 'label' => 'Standard cottage'],
                'image' => 'images/illustrative/coastal-stay.jpg',
                'gallery' => ['images/illustrative/coastal-stay.jpg', 'images/illustrative/samal-coast.jpg'],
                'amenities' => ['pool' => 'confirmed_yes', 'beachfront' => 'confirmed_yes', 'parking' => 'confirmed_yes'],
                'atmospheres' => ['quiet' => 'confirmed_yes', 'family' => 'confirmed_yes'],
                'cuisines' => [],
                'transport' => '25-minute van or tricycle ride from Babak Wharf.',
                'policies' => 'Sample policy: Check-in 2:00 PM · Check-out 12:00 PM.',
                'attrs' => ['capacity' => '2–4 guests per cottage', 'facilities' => 'Private rooms, shared pool'],
                'status' => 'published',
            ],
            [
                'slug' => 'poblacion-boutique-hotel-demo',
                'official_name' => 'Poblacion Courtyard Hotel (Sample)',
                'city_id' => $davaoId,
                'primary' => 'hotels',
                'extra_cats' => ['stays'],
                'summary' => 'Calm mid-range city hotel steps from downtown dining and cultural landmarks.',
                'description' => 'Demonstration record representing an accessible downtown Davao City hotel.',
                'address_line' => 'Poblacion District, Davao City',
                'lat' => 7.0715, 'lng' => 125.6095,
                'price' => ['unit' => 'per_night', 'min' => 2200, 'max' => 3800, 'label' => 'Double room'],
                'image' => 'images/illustrative/coastal-stay.jpg',
                'gallery' => ['images/illustrative/coastal-stay.jpg'],
                'amenities' => ['wifi' => 'confirmed_yes', 'aircon' => 'confirmed_yes', 'accessible' => 'confirmed_yes', 'parking' => 'confirmed_yes'],
                'atmospheres' => ['quiet' => 'confirmed_yes'],
                'cuisines' => [],
                'transport' => '20–30 minutes from Francisco Bangoy International Airport by taxi or ride-hailing.',
                'policies' => 'Sample policy: Check-in 2:00 PM · Check-out 12:00 PM.',
                'attrs' => ['capacity' => '2 guests per room', 'facilities' => 'Private en-suite bath'],
                'status' => 'published',
            ],
            [
                'slug' => 'eden-nature-park-demo',
                'official_name' => 'Eden Nature Park & Resort (Sample)',
                'city_id' => $davaoId,
                'primary' => 'nature',
                'extra_cats' => ['recreation'],
                'summary' => 'Cool highland sanctuary with pine trails, organic gardens, and family activities.',
                'description' => 'Demonstration record illustrating a Davao highland nature excursion in Toril.',
                'address_line' => 'Barangay Eden, Toril, Davao City',
                'lat' => 7.0315, 'lng' => 125.4328,
                'price' => ['unit' => 'entrance_fee', 'min' => 350, 'max' => 1200, 'label' => 'Day pass'],
                'image' => 'images/illustrative/highland-nature.jpg',
                'gallery' => ['images/illustrative/highland-nature.jpg', 'images/illustrative/local-flavors.jpg'],
                'amenities' => ['parking' => 'confirmed_yes', 'accessible' => 'unknown'],
                'atmospheres' => ['quiet' => 'confirmed_yes', 'family' => 'confirmed_yes', 'scenic' => 'confirmed_yes'],
                'cuisines' => ['filipino'],
                'transport' => '45–60 minute drive southwest from downtown Davao via Toril.',
                'policies' => 'Sample policy: Guided shuttle recommended for steeper garden trails.',
                'attrs' => ['difficulty' => 'Easy to moderate', 'duration' => 'Half day (3–5 hours)', 'guide_required' => 'Optional'],
                'status' => 'published',
            ],
            [
                'slug' => 'davao-heritage-museum-demo',
                'official_name' => 'Museo Dabawenyo Heritage Hall (Sample)',
                'city_id' => $davaoId,
                'primary' => 'culture',
                'extra_cats' => [],
                'summary' => 'Regional history museum showcasing indigenous crafts, ceramics, and Davao heritage.',
                'description' => 'Demonstration record for a cultural and historical stop in central Davao City.',
                'address_line' => 'Pichon St, Poblacion, Davao City',
                'lat' => 7.0662, 'lng' => 125.6079,
                'price' => ['unit' => 'entrance_fee', 'min' => 0, 'max' => 0, 'label' => 'Free public entry'],
                'image' => 'images/illustrative/dining-evening.jpg',
                'gallery' => ['images/illustrative/dining-evening.jpg'],
                'amenities' => ['aircon' => 'confirmed_yes', 'accessible' => 'unknown'],
                'atmospheres' => ['quiet' => 'confirmed_yes', 'family' => 'confirmed_yes'],
                'cuisines' => [],
                'transport' => 'Central Poblacion — reachable by jeepney or short taxi ride.',
                'policies' => 'Sample policy: Flash photography restricted inside galleries.',
                'attrs' => ['duration' => '1–2 hours', 'guide_required' => 'Not required'],
                'status' => 'published',
            ],
            [
                'slug' => 'samal-island-hopping-demo',
                'official_name' => 'Samal Gulf Reef & Sandbar Tour (Sample)',
                'city_id' => $samalId,
                'primary' => 'recreation',
                'extra_cats' => ['nature', 'beaches'],
                'summary' => 'Half-day recreational boat hop connecting snorkeling reefs and calm sandbars.',
                'description' => 'Demonstration record for an organized group recreational activity around Samal.',
                'address_line' => 'Babak / Kaputian Coast, Samal Island',
                'lat' => 7.0221, 'lng' => 125.6889,
                'price' => ['unit' => 'per_group', 'min' => 2800, 'max' => 4500, 'label' => 'Private boat charter'],
                'image' => 'images/illustrative/beach-daytrip.jpg',
                'gallery' => ['images/illustrative/beach-daytrip.jpg', 'images/illustrative/samal-coast.jpg'],
                'amenities' => ['beachfront' => 'confirmed_yes'],
                'atmospheres' => ['barkada' => 'confirmed_yes', 'family' => 'confirmed_yes', 'scenic' => 'confirmed_yes'],
                'cuisines' => [],
                'transport' => 'Departs from authorized wharves in Davao or Samal.',
                'policies' => 'Sample policy: Weather-dependent; life vests required.',
                'attrs' => ['difficulty' => 'Easy', 'duration' => '4–5 hours', 'safety' => 'Coast Guard clearance required'],
                'status' => 'published',
            ],
            // UNPUBLISHED RECORDS — must NEVER appear in public discovery!
            [
                'slug' => 'unpublished-draft-cafe',
                'official_name' => 'Unpublished Draft Roaster (Hidden)',
                'city_id' => $davaoId,
                'primary' => 'cafes',
                'extra_cats' => [],
                'summary' => 'Draft record not yet approved for public display.',
                'description' => 'Should never be visible in public discovery, search, or maps.',
                'address_line' => 'Davao City',
                'lat' => 7.0750, 'lng' => 125.6100,
                'price' => ['unit' => 'per_person', 'min' => 150, 'max' => 300, 'label' => 'Draft'],
                'image' => 'images/illustrative/cafe-interior.jpg',
                'gallery' => ['images/illustrative/cafe-interior.jpg'],
                'amenities' => ['wifi' => 'confirmed_yes'],
                'atmospheres' => ['quiet' => 'confirmed_yes'],
                'cuisines' => [],
                'transport' => null,
                'policies' => null,
                'attrs' => [],
                'status' => 'draft',
            ],
        ];

        foreach ($records as $r) {
            DB::table('destinations')->updateOrInsert(
                ['slug' => $r['slug']],
                [
                    'city_id' => $r['city_id'],
                    'primary_category_id' => $cats[$r['primary']],
                    'official_name' => $r['official_name'],
                    'summary' => $r['summary'],
                    'description' => $r['description'],
                    'address_line' => $r['address_line'],
                    'latitude' => $r['lat'],
                    'longitude' => $r['lng'],
                    'transportation_guidance' => $r['transport'],
                    'policies' => $r['policies'],
                    'category_attributes' => json_encode($r['attrs']),
                    'publication_status' => $r['status'],
                    'verification_status' => 'unverified',
                    'operating_status' => 'open',
                    'is_sample_data' => true,
                    'published_at' => $r['status'] === 'published' ? now() : null,
                    'updated_at' => now(),
                    'created_at' => now(),
                ]
            );
            $destId = DB::table('destinations')->where('slug', $r['slug'])->value('id');

            // Categories (primary + additional)
            DB::table('destination_category_assignments')->where('destination_id', $destId)->delete();
            foreach (array_unique(array_merge([$r['primary']], $r['extra_cats'])) as $catSlug) {
                DB::table('destination_category_assignments')->insert([
                    'destination_id' => $destId,
                    'category_id' => $cats[$catSlug],
                ]);
            }

            // Price
            DB::table('destination_prices')->where('destination_id', $destId)->delete();
            DB::table('destination_prices')->insert([
                'destination_id' => $destId,
                'price_unit_id' => $units[$r['price']['unit']],
                'label' => $r['price']['label'],
                'amount_min_php' => $r['price']['min'],
                'amount_max_php' => $r['price']['max'],
                'is_estimated' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            // Media
            DB::table('destination_media')->where('destination_id', $destId)->delete();
            foreach ($r['gallery'] as $idx => $path) {
                DB::table('destination_media')->insert([
                    'destination_id' => $destId,
                    'media_license_id' => $licenseId,
                    'file_path' => $path,
                    'alt_text' => "Illustrative travel photography for {$r['official_name']}",
                    'attribution' => 'Unsplash (Illustrative sample photo — does not depict the specific establishment)',
                    'is_illustrative' => true,
                    'is_primary' => $idx === 0,
                    'sort_order' => $idx,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }

            // Amenities with explicit confirmation_status
            DB::table('destination_amenities')->where('destination_id', $destId)->delete();
            foreach ($r['amenities'] as $amSlug => $confStatus) {
                DB::table('destination_amenities')->insert([
                    'destination_id' => $destId,
                    'amenity_id' => $amenities[$amSlug],
                    'confirmation_status' => $confStatus,
                ]);
            }

            // Atmospheres
            DB::table('destination_atmospheres')->where('destination_id', $destId)->delete();
            foreach ($r['atmospheres'] as $atSlug => $confStatus) {
                DB::table('destination_atmospheres')->insert([
                    'destination_id' => $destId,
                    'atmosphere_attribute_id' => $atmospheres[$atSlug],
                    'confirmation_status' => $confStatus,
                ]);
            }

            // Cuisines
            DB::table('destination_cuisines')->where('destination_id', $destId)->delete();
            foreach ($r['cuisines'] as $cSlug) {
                DB::table('destination_cuisines')->insert([
                    'destination_id' => $destId,
                    'cuisine_id' => $cuisines[$cSlug],
                    'confirmation_status' => 'confirmed_yes',
                ]);
            }
        }

        // Database-driven Curated Collections for the Concept D Homepage
        foreach ([
            [
                'slug' => 'slow-days-in-samal',
                'title' => 'Slow days in Samal',
                'kicker' => 'Island experiences',
                'summary' => 'Coves, day-trip beaches, and quiet coastal stays across the gulf.',
                'placement' => 'inspiration_lead',
                'cover_image_path' => 'images/illustrative/samal-coast.jpg',
                'cover_alt_text' => 'Illustrative coastal shoreline representing Samal Island',
                'target_area_slug' => 'samal',
                'target_category_slug' => null,
                'target_query' => null,
                'sort_order' => 1,
            ],
            [
                'slug' => 'coffee-and-quiet-corners',
                'title' => 'Coffee & quiet corners',
                'kicker' => null,
                'summary' => 'Study-friendly Davao cafés with Wi-Fi and calm seating.',
                'placement' => 'inspiration_side',
                'cover_image_path' => 'images/illustrative/cafe-interior.jpg',
                'cover_alt_text' => 'Illustrative specialty café interior',
                'target_area_slug' => 'davao',
                'target_category_slug' => 'cafes',
                'target_query' => 'Quiet café in Davao with Wi-Fi',
                'sort_order' => 2,
            ],
            [
                'slug' => 'closer-to-nature',
                'title' => 'Closer to nature',
                'kicker' => null,
                'summary' => 'Cool highland sanctuaries and pine trails in Toril.',
                'placement' => 'inspiration_side',
                'cover_image_path' => 'images/illustrative/highland-nature.jpg',
                'cover_alt_text' => 'Illustrative highland forest trail',
                'target_area_slug' => null,
                'target_category_slug' => 'nature',
                'target_query' => null,
                'sort_order' => 3,
            ],
            [
                'slug' => 'places-for-two',
                'title' => 'For two',
                'kicker' => null,
                'summary' => 'Intimate heritage dining and sunset terraces.',
                'placement' => 'experience',
                'cover_image_path' => 'images/illustrative/dining-evening.jpg',
                'cover_alt_text' => 'Illustrative evening dining table',
                'target_area_slug' => null,
                'target_category_slug' => null,
                'target_query' => 'Somewhere nice for a date',
                'sort_order' => 4,
            ],
            [
                'slug' => 'weekend-retreats',
                'title' => 'Weekend retreats',
                'kicker' => null,
                'summary' => 'Private garden cottages and quiet overnight stays.',
                'placement' => 'experience',
                'cover_image_path' => 'images/illustrative/coastal-stay.jpg',
                'cover_alt_text' => 'Illustrative coastal staycation villa',
                'target_area_slug' => null,
                'target_category_slug' => 'stays',
                'target_query' => null,
                'sort_order' => 5,
            ],
            [
                'slug' => 'local-flavors',
                'title' => 'Local flavors',
                'kicker' => null,
                'summary' => 'Mindanao grilled classics and coastal eateries.',
                'placement' => 'experience',
                'cover_image_path' => 'images/illustrative/local-flavors.jpg',
                'cover_alt_text' => 'Illustrative Mindanao dining spread',
                'target_area_slug' => null,
                'target_category_slug' => 'dining',
                'target_query' => null,
                'sort_order' => 6,
            ],
        ] as $col) {
            DB::table('curated_collections')->updateOrInsert(
                ['slug' => $col['slug']],
                array_merge($col, ['is_illustrative_media' => true, 'is_published' => true, 'updated_at' => now(), 'created_at' => now()])
            );
        }
    }
}
