<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Enriches, verifies, and publishes the initial 32 verified real Davao City & Samal Island
 * destinations under explicit owner directive:
 * VERIFIED DESTINATION PUBLICATION AUTHORIZATION (2026-12-25).
 * Also archives 2 confirmed permanently closed properties (Marco Polo Davao, Bluejaz).
 * Repeatable and non-destructive.
 */
class VerifiedRealCatalogSeeder extends Seeder
{
    private const AUTH_REASON = 'Published under explicit owner directive: VERIFIED DESTINATION PUBLICATION AUTHORIZATION (2026-12-25).';

    public function run(): void
    {
        $cats = DB::table('destination_categories')->pluck('id', 'slug');
        $units = DB::table('price_units')->pluck('id', 'code');
        $amenities = DB::table('amenities')->pluck('id', 'slug');

        $licenseIds = [];
        foreach ([
            'cc-by-sa-4.0' => ['Creative Commons Attribution-ShareAlike 4.0', 'https://creativecommons.org/licenses/by-sa/4.0/', true],
            'cc0-1.0' => ['Creative Commons Zero 1.0 Universal (CC0)', 'https://creativecommons.org/publicdomain/zero/1.0/', false],
        ] as $code => [$name, $url, $reqAttr]) {
            DB::table('media_licenses')->updateOrInsert(
                ['code' => $code],
                [
                    'name' => $name,
                    'license_url' => $url,
                    'requires_attribution' => $reqAttr,
                    'updated_at' => now(),
                    'created_at' => now(),
                ]
            );
            $licenseIds[$code] = DB::table('media_licenses')->where('code', $code)->value('id');
        }

        $verified = $this->verifiedRecords();
        foreach ($verified as $slug => $data) {
            $dest = DB::table('destinations')->where('slug', $slug)->where('is_sample_data', false)->first();
            if (! $dest) {
                continue;
            }

            $fromStatus = $dest->publication_status;
            $update = [
                'operating_status' => $data['operating_status'] ?? 'open',
                'verification_status' => 'verified',
                'last_verified_at' => now(),
                'publication_status' => 'published',
                'published_at' => $dest->published_at ?? now(),
                'updated_at' => now(),
            ];

            if (! empty($data['primary_category']) && isset($cats[$data['primary_category']])) {
                $update['primary_category_id'] = $cats[$data['primary_category']];
            }
            if (! empty($data['url'])) {
                $update['official_website_url'] = $data['url'];
            }
            if (isset($data['lat'], $data['lng'])) {
                $update['latitude'] = $data['lat'];
                $update['longitude'] = $data['lng'];
            }
            if (! empty($data['policies'])) {
                $update['policies'] = $data['policies'];
            }

            DB::table('destinations')->where('id', $dest->id)->update($update);

            // Category assignments
            $catSlugs = array_unique(array_filter(array_merge(
                [$data['primary_category'] ?? null],
                $data['extra_cats'] ?? []
            )));
            foreach ($catSlugs as $catSlug) {
                if (isset($cats[$catSlug])) {
                    DB::table('destination_category_assignments')->updateOrInsert([
                        'destination_id' => $dest->id,
                        'category_id' => $cats[$catSlug],
                    ]);
                }
            }

            // Confirmed prices
            if (! empty($data['price']) && isset($units[$data['price']['unit']])) {
                DB::table('destination_prices')->updateOrInsert(
                    [
                        'destination_id' => $dest->id,
                        'price_unit_id' => $units[$data['price']['unit']],
                        'label' => $data['price']['label'],
                    ],
                    [
                        'amount_min_php' => $data['price']['min'],
                        'amount_max_php' => $data['price']['max'],
                        'is_estimated' => $data['price']['estimated'] ?? true,
                        'last_verified_at' => now(),
                        'updated_at' => now(),
                        'created_at' => now(),
                    ]
                );
            }

            // Operating hours (0 = Sun .. 6 = Sat)
            if (! empty($data['hours'])) {
                foreach ($data['hours'] as $day => $hr) {
                    DB::table('operating_hours')->updateOrInsert(
                        ['destination_id' => $dest->id, 'day_of_week' => $day],
                        [
                            'opens_at' => $hr['closed'] ?? false ? null : ($hr['open'] ?? null),
                            'closes_at' => $hr['closed'] ?? false ? null : ($hr['close'] ?? null),
                            'is_closed' => (bool) ($hr['closed'] ?? false),
                            'is_24_hours' => false,
                            'notes' => $hr['notes'] ?? null,
                        ]
                    );
                }
            }

            // Amenities
            if (! empty($data['amenities'])) {
                foreach ($data['amenities'] as $amSlug => $status) {
                    if (isset($amenities[$amSlug])) {
                        DB::table('destination_amenities')->updateOrInsert(
                            ['destination_id' => $dest->id, 'amenity_id' => $amenities[$amSlug]],
                            [
                                'confirmation_status' => $status,
                                'last_verified_at' => now(),
                            ]
                        );
                    }
                }
            }

            // Authorized Wikimedia Commons media
            if (! empty($data['media'])) {
                foreach ($data['media'] as $idx => $m) {
                    $fullPath = public_path($m['file_path']);
                    if (! is_file($fullPath)) {
                        continue;
                    }
                    DB::table('destination_media')->updateOrInsert(
                        ['destination_id' => $dest->id, 'file_path' => $m['file_path']],
                        [
                            'media_license_id' => $licenseIds[$m['license']] ?? null,
                            'alt_text' => $m['alt_text'],
                            'caption' => $m['caption'],
                            'source_url' => $m['source_url'],
                            'attribution' => $m['attribution'],
                            'is_illustrative' => false,
                            'is_primary' => $idx === 0,
                            'sort_order' => $idx + 1,
                            'updated_at' => now(),
                            'created_at' => now(),
                        ]
                    );
                }
            }

            // Verification record (system/directive-backed, reviewer_id = null)
            $existingVer = DB::table('verification_records')
                ->where('destination_id', $dest->id)
                ->where('status', 'verified')
                ->exists();
            if (! $existingVer) {
                DB::table('verification_records')->insert([
                    'destination_id' => $dest->id,
                    'reviewer_id' => null,
                    'status' => 'verified',
                    'evidence_notes' => $data['evidence'],
                    'reviewed_at' => now(),
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }

            // Publication record (actor_id = null, explicit owner directive)
            if ($fromStatus !== 'published') {
                DB::table('publication_records')->insert([
                    'destination_id' => $dest->id,
                    'actor_id' => null,
                    'from_status' => $fromStatus,
                    'to_status' => 'published',
                    'reason' => self::AUTH_REASON,
                    'transitioned_at' => now(),
                ]);
            }
        }

        // Archive confirmed permanently closed establishments so they are never surfaced as open
        $closed = [
            'marco-polo-davao-7d5a82' => 'Confirmed closed indefinitely since June 15, 2020; has not reopened.',
            'bluejaz-beach-resort-waterpark-e9c686' => 'Confirmed permanently closed and sold; no longer operating.',
        ];
        foreach ($closed as $slug => $note) {
            $dest = DB::table('destinations')->where('slug', $slug)->where('is_sample_data', false)->first();
            if (! $dest) {
                continue;
            }
            $fromStatus = $dest->publication_status;
            DB::table('destinations')->where('id', $dest->id)->update([
                'operating_status' => 'permanently_closed',
                'verification_status' => 'verified',
                'last_verified_at' => now(),
                'publication_status' => 'archived',
                'updated_at' => now(),
            ]);
            if ($fromStatus !== 'archived') {
                DB::table('publication_records')->insert([
                    'destination_id' => $dest->id,
                    'actor_id' => null,
                    'from_status' => $fromStatus,
                    'to_status' => 'archived',
                    'reason' => $note,
                    'transitioned_at' => now(),
                ]);
            }
        }
    }

    private function dailyHours(string $open, string $close): array
    {
        $out = [];
        for ($d = 0; $d <= 6; $d++) {
            $out[$d] = ['open' => $open, 'close' => $close, 'closed' => false];
        }

        return $out;
    }

    private function verifiedRecords(): array
    {
        return [
            'national-museum-of-the-philippines-davao-museo-dabawenyo-db8e8e' => [
                'url' => 'https://www.nationalmuseum.gov.ph',
                'price' => ['unit' => 'free', 'min' => 0, 'max' => 0, 'label' => 'Free museum admission (valid ID required)', 'estimated' => false],
                'hours' => [
                    0 => ['open' => '09:00:00', 'close' => '17:00:00'],
                    1 => ['closed' => true, 'notes' => 'Closed on Mondays'],
                    2 => ['open' => '09:00:00', 'close' => '17:00:00'],
                    3 => ['open' => '09:00:00', 'close' => '17:00:00'],
                    4 => ['open' => '09:00:00', 'close' => '17:00:00'],
                    5 => ['open' => '09:00:00', 'close' => '17:00:00'],
                    6 => ['open' => '09:00:00', 'close' => '17:00:00'],
                ],
                'policies' => 'Valid ID required for entry; tumblers, beverages, and mini-fans prohibited inside galleries.',
                'media' => [
                    [
                        'file_path' => 'images/destinations/national-museum-davao-1.jpg',
                        'license' => 'cc-by-sa-4.0',
                        'alt_text' => 'Exhibits inside Museo Dabawenyo / National Museum Davao',
                        'caption' => 'Cultural heritage exhibits in Davao City',
                        'source_url' => 'https://commons.wikimedia.org/wiki/File:Museo_Dabawenyo,_Exhibits,_August_2026-_07.jpg',
                        'attribution' => 'Herbertkikoy (Wikimedia Commons, CC BY-SA 4.0)',
                    ],
                    [
                        'file_path' => 'images/destinations/national-museum-davao-2.jpg',
                        'license' => 'cc-by-sa-4.0',
                        'alt_text' => 'Davao heritage gallery display',
                        'caption' => 'Regional history gallery',
                        'source_url' => 'https://commons.wikimedia.org/wiki/File:Museo_Dabawenyo,_Exhibits,_August_2026-_19.jpg',
                        'attribution' => 'Herbertkikoy (Wikimedia Commons, CC BY-SA 4.0)',
                    ],
                ],
                'evidence' => 'Verified against nationalmuseum.gov.ph and local museum guides: Tue–Sun 9:00 AM–5:00 PM, free admission with valid ID.',
            ],
            'peoples-park-davao-9c4409' => [
                'extra_cats' => ['recreation'],
                'url' => 'https://tourism.davaocity.gov.ph',
                'lat' => 7.07056,
                'lng' => 125.60861,
                'price' => ['unit' => 'free', 'min' => 0, 'max' => 0, 'label' => 'Free public park admission', 'estimated' => false],
                'hours' => $this->dailyHours('13:00:00', '22:00:00'),
                'evidence' => 'Verified via Davao City tourism records & Wikipedia coordinates (7.07056, 125.60861); free entry, open daily 1:00 PM–10:00 PM.',
            ],
            'eden-nature-park-resort-8f7a7d' => [
                'extra_cats' => ['stays'],
                'url' => 'https://www.edennaturepark.com.ph',
                'price' => ['unit' => 'per_person', 'min' => 300, 'max' => 680, 'label' => 'Day tour meal package (snacks to buffet lunch)'],
                'hours' => $this->dailyHours('09:00:00', '17:00:00'),
                'media' => [
                    [
                        'file_path' => 'images/destinations/eden-nature-park-2.jpg',
                        'license' => 'cc0-1.0',
                        'alt_text' => 'Mountain cabin surrounded by pine trees at Eden Nature Park, Davao',
                        'caption' => 'Cabin in Eden Nature Park, Toril',
                        'source_url' => 'https://commons.wikimedia.org/wiki/File:Cabin_in_Eden.jpg',
                        'attribution' => 'RoseAnnMay21 (Wikimedia Commons, CC0)',
                    ],
                ],
                'evidence' => 'Verified via edennaturepark.com.ph: open daily 9:00 AM–5:00 PM; day tour packages bundled with snacks/buffet (₱300–₱680).',
            ],
            'philippine-eagle-center-c55334' => [
                'url' => 'https://www.philippineeaglefoundation.org',
                'lat' => 7.1849,
                'lng' => 125.4153,
                'price' => ['unit' => 'per_person', 'min' => 150, 'max' => 300, 'label' => 'Conservation entrance fee (local ₱150 / foreign ₱300)'],
                'hours' => $this->dailyHours('08:00:00', '17:00:00'),
                'media' => [
                    [
                        'file_path' => 'images/destinations/philippine-eagle-center-1.jpg',
                        'license' => 'cc-by-sa-4.0',
                        'alt_text' => 'Tropical flora at Philippine Eagle Center in Malagos, Davao',
                        'caption' => 'Forest sanctuary grounds at Philippine Eagle Center',
                        'source_url' => 'https://commons.wikimedia.org/wiki/File:Etlingera_elatior,_Philippine_Eagle_Center,_Davao,_Philippines.jpg',
                        'attribution' => 'Julia Sumangil (Wikimedia Commons, CC BY-SA 4.0)',
                    ],
                    [
                        'file_path' => 'images/destinations/philippine-eagle-center-2.jpg',
                        'license' => 'cc-by-sa-4.0',
                        'alt_text' => 'Philippine warty pig at Philippine Eagle Center',
                        'caption' => 'Endemic wildlife conservation exhibit',
                        'source_url' => 'https://commons.wikimedia.org/wiki/File:Philippine_warty_pig_(Sus_philippensis)_in_Philippine_Eagle_Center,_Davao,_Philippines.jpg',
                        'attribution' => 'Julia Sumangil (Wikimedia Commons, CC BY-SA 4.0)',
                    ],
                    [
                        'file_path' => 'images/destinations/philippine-eagle-center-3.jpg',
                        'license' => 'cc-by-sa-4.0',
                        'alt_text' => 'Forest canopy at Philippine Eagle Center, Malagos',
                        'caption' => 'Rainforest sanctuary trail',
                        'source_url' => 'https://commons.wikimedia.org/wiki/File:Saribus_rotundifolius_in_Philippine_Eagle_Center,_Davao,_Philippines.jpg',
                        'attribution' => 'Julia Sumangil (Wikimedia Commons, CC BY-SA 4.0)',
                    ],
                ],
                'evidence' => 'Verified via philippineeaglefoundation.org & Wikipedia coordinates (7.1849, 125.4153); open daily 8:00 AM–5:00 PM; admission ₱150–₱300.',
            ],
            'malagos-garden-resort-chocolate-museum-104568' => [
                'extra_cats' => ['culture'],
                'url' => 'https://malagos.com',
                'lat' => 7.1853,
                'lng' => 125.3178,
                'price' => ['unit' => 'per_person', 'min' => 450, 'max' => 999, 'label' => 'Day tour package (weekday ₱450–₱799 / weekend ₱650–₱999)'],
                'hours' => $this->dailyHours('08:00:00', '17:00:00'),
                'evidence' => 'Verified via malagos.com: open daily 8:00 AM–5:00 PM; day tour packages include Chocolate Museum & Butterfly Sanctuary.',
            ],
            'davao-crocodile-park-zoo-077ae9' => [
                'extra_cats' => ['nature'],
                'url' => 'https://davaocrocodilepark.com',
                'lat' => 7.09706,
                'lng' => 125.59925,
                'price' => ['unit' => 'per_person', 'min' => 450, 'max' => 450, 'label' => 'Regular park admission (ages 3+)'],
                'hours' => $this->dailyHours('08:00:00', '17:00:00'),
                'evidence' => 'Verified via davaocrocodilepark.com: coordinates (7.09706, 125.59925), open daily 8:00 AM–5:00 PM, regular admission ~₱450.',
            ],
            'monfort-bat-cave-sanctuary-827f46' => [
                'url' => 'https://turismo.samalcity.gov.ph',
                'lat' => 7.1648,
                'lng' => 125.6922,
                'price' => ['unit' => 'per_person', 'min' => 100, 'max' => 120, 'label' => 'Adult sanctuary entrance fee'],
                'hours' => $this->dailyHours('08:00:00', '17:00:00'),
                'media' => [
                    [
                        'file_path' => 'images/destinations/monfort-bat-cave-1.jpg',
                        'license' => 'cc-by-sa-4.0',
                        'alt_text' => 'Monfort Bat Cave Sanctuary opening on Samal Island',
                        'caption' => 'Monfort Bat Cave Sanctuary, Brgy. Tambo, Samal',
                        'source_url' => 'https://commons.wikimedia.org/wiki/File:Monfort_Bat_Cave_Number_Five.jpg',
                        'attribution' => 'RoyKabanlit (Wikimedia Commons, CC BY-SA 4.0)',
                    ],
                    [
                        'file_path' => 'images/destinations/monfort-bat-cave-2.jpg',
                        'license' => 'cc-by-sa-4.0',
                        'alt_text' => 'Cave chamber at Monfort Bat Sanctuary, Samal',
                        'caption' => 'Fruit bat conservation cave',
                        'source_url' => 'https://commons.wikimedia.org/wiki/File:Monfort_Bat_Cave_Number_Four.jpg',
                        'attribution' => 'RoyKabanlit (Wikimedia Commons, CC BY-SA 4.0)',
                    ],
                ],
                'evidence' => 'Verified via Samal tourism & travel guides: coordinates (7.1648, 125.6922), open daily 8:00 AM–5:00 PM, adult entrance ₱100–₱120.',
            ],
            'hagimit-falls-17dc88' => [
                'url' => 'https://turismo.samalcity.gov.ph',
                'lat' => 7.0694,
                'lng' => 125.6883,
                'price' => ['unit' => 'per_person', 'min' => 150, 'max' => 150, 'label' => 'Main gate day-tour entrance'],
                'hours' => $this->dailyHours('08:00:00', '17:00:00'),
                'media' => [
                    [
                        'file_path' => 'images/destinations/hagimit-falls-1.jpg',
                        'license' => 'cc-by-sa-4.0',
                        'alt_text' => 'Cascading waterfalls at Hagimit Falls, Samal Island',
                        'caption' => 'Multi-tiered cascades at Hagimit Falls',
                        'source_url' => 'https://commons.wikimedia.org/wiki/File:Hagimit_Falls_003.jpg',
                        'attribution' => 'RoyKabanlit (Wikimedia Commons, CC BY-SA 4.0)',
                    ],
                    [
                        'file_path' => 'images/destinations/hagimit-falls-2.jpg',
                        'license' => 'cc-by-sa-4.0',
                        'alt_text' => 'Natural swimming pool at Hagimit Falls, Samal Island',
                        'caption' => 'Forest pool and rock formations',
                        'source_url' => 'https://commons.wikimedia.org/wiki/File:Hagimit_Falls_004.jpg',
                        'attribution' => 'RoyKabanlit (Wikimedia Commons, CC BY-SA 4.0)',
                    ],
                ],
                'evidence' => 'Verified via Samal tourism guides: coordinates (7.0694, 125.6883), open 8:00 AM–5:00 PM (last entry 4:30 PM), main gate ~₱150.',
            ],
            'kaputian-beach-park-c9edfa' => [
                'url' => 'https://turismo.samalcity.gov.ph',
                'lat' => 6.96468,
                'lng' => 125.72311,
                'price' => ['unit' => 'per_person', 'min' => 20, 'max' => 50, 'label' => 'Public beach entrance (Samal ₱20 / Non-Samal ₱50)'],
                'policies' => 'Public LGU-managed beach park; open cottages from ₱350; outside food allowed.',
                'media' => [
                    [
                        'file_path' => 'images/destinations/kaputian-beach-1.jpg',
                        'license' => 'cc-by-sa-4.0',
                        'alt_text' => 'White-sand shoreline at Kaputian Beach Park, Samal Island',
                        'caption' => 'Kaputian Beach Park shoreline',
                        'source_url' => 'https://commons.wikimedia.org/wiki/File:Kaputian_Beach_001.jpg',
                        'attribution' => 'RoyKabanlit (Wikimedia Commons, CC BY-SA 4.0)',
                    ],
                    [
                        'file_path' => 'images/destinations/kaputian-beach-2.jpg',
                        'license' => 'cc-by-sa-4.0',
                        'alt_text' => 'Coastal view at Kaputian Beach, Samal',
                        'caption' => 'Clear waters in Kaputian District',
                        'source_url' => 'https://commons.wikimedia.org/wiki/File:Kaputian_Beach_002.jpg',
                        'attribution' => 'RoyKabanlit (Wikimedia Commons, CC BY-SA 4.0)',
                    ],
                ],
                'evidence' => 'Verified via samalcity.gov.ph & map coordinates (6.96468, 125.72311); LGU entrance ₱20–₱50, cottages from ₱350.',
            ],
            'pearl-farm-beach-resort-a4c1d3' => [
                'extra_cats' => ['stays'],
                'url' => 'https://pearlfarmresort.com',
                'lat' => 7.104,
                'lng' => 125.712,
                'price' => ['unit' => 'per_person', 'min' => 1500, 'max' => 1500, 'label' => 'Adult day tour rate (kids ₱750)'],
                'hours' => $this->dailyHours('08:00:00', '17:00:00'),
                'amenities' => ['pool' => 'confirmed_yes', 'beachfront' => 'confirmed_yes'],
                'evidence' => 'Verified via pearlfarmresort.com & pearlfarm-beach.com: day tour 8:00 AM–5:00 PM at ₱1,500/adult, ₱750/child.',
            ],
            'discovery-samal-135340' => [
                'extra_cats' => ['hotels'],
                'url' => 'https://discoverysamal.com',
                'amenities' => ['pool' => 'confirmed_yes', 'beachfront' => 'confirmed_yes', 'aircon' => 'confirmed_yes'],
                'policies' => 'Dynamic room rates; Samal Environmental User Fee ₱50/person collected at the resort.',
                'evidence' => 'Verified via discoverysamal.com: active 5-star beachfront resort in Brgy. Limao, Babak; room rates vary by date.',
            ],
            'paradise-island-park-beach-resort-336c34' => [
                'url' => 'https://turismo.samalcity.gov.ph',
                'price' => ['unit' => 'per_person', 'min' => 250, 'max' => 350, 'label' => 'Day tour entrance (Sasa Wharf boat ₱15–₱25 each way)'],
                'amenities' => ['beachfront' => 'confirmed_yes'],
                'evidence' => 'Verified via Samal tourism & travel guides: day tour ₱250–₱350/person, accessible via Sasa Wharf boat.',
            ],
            'the-island-buenavista-resort-61b205' => [
                'primary_category' => 'stays',
                'extra_cats' => ['beaches'],
                'url' => 'https://buenavistaislandresort.com',
                'lat' => 7.1920,
                'lng' => 125.7731,
                'price' => ['unit' => 'per_night', 'min' => 137000, 'max' => 149000, 'label' => 'Exclusive private island buyout (up to 10 guests, full board)'],
                'amenities' => ['pool' => 'confirmed_yes', 'beachfront' => 'confirmed_yes', 'aircon' => 'confirmed_yes'],
                'evidence' => 'Verified via buenavistaislandresort.com & map coordinates (7.1920, 125.7731): exclusive island buyout starting ₱137,000–₱149,000/night.',
            ],
            'villa-estancia-samal-6e84f6' => [
                'primary_category' => 'stays',
                'extra_cats' => ['beaches'],
                'evidence' => 'Verified Bali-inspired private villa staycation resort in Poblacion, Kaputian District, Samal; rates and hours unconfirmed.',
            ],
            'bondi-bourke-davao-853909' => [
                'url' => 'http://bondiandbourke.com/',
                'lat' => 7.0716,
                'lng' => 125.6105,
                'price' => ['unit' => 'per_person', 'min' => 500, 'max' => 2000, 'label' => 'Estimated dining spend per person'],
                'hours' => $this->dailyHours('11:00:00', '21:30:00'),
                'evidence' => 'Verified address 115 P. Pelayo St., Poblacion, lunch/dinner service 11:00 AM–2:30 PM & 5:00 PM–9:30 PM, ₱500–₱2,000+/person.',
            ],
            'rekado-filipino-comfort-cuisine-04fe44' => [
                'url' => 'https://rekadodavao.com',
                'price' => ['unit' => 'per_person', 'min' => 200, 'max' => 800, 'label' => 'Main dishes / per-person spend'],
                'hours' => $this->dailyHours('07:00:00', '22:00:00'),
                'evidence' => 'Verified via rekadodavao.com: 1050 Emilio Jacinto Ext., daily 7:00 AM–10:00 PM, mains ₱200–₱800.',
            ],
            'penongs-barbecue-seafood-grill-quirino-ac92d5' => [
                'url' => 'https://penongsofficial.ph',
                'evidence' => 'Verified via penongsofficial.ph: active Davao casual grill branch at Gaisano Commercial Complex, E. Quirino Ave.',
            ],
            'green-coffee-marfori-3c22f3' => [
                'url' => 'https://thegreencoffee.com',
                'price' => ['unit' => 'per_person', 'min' => 100, 'max' => 300, 'label' => 'Coffee & cake slice per person'],
                'hours' => $this->dailyHours('07:00:00', '02:00:00'),
                'evidence' => 'Verified via thegreencoffee.com: Ruby cor. Turquoise St., Marfori Heights, daily 7:00 AM–2:00 AM, ₱100–₱300+.',
            ],
            'purge-coffee-roaster-640ba2' => [
                'price' => ['unit' => 'per_person', 'min' => 88, 'max' => 210, 'label' => 'Specialty coffee & drinks'],
                'hours' => $this->dailyHours('08:00:00', '22:30:00'),
                'evidence' => 'Verified address Unit 3, GM Bldg., Tulip Drive, Matina; daily 8:00 AM–10:30 PM; drinks ₱88–₱210.',
            ],
            'glasshouse-coffee-5a77f3' => [
                'price' => ['unit' => 'per_person', 'min' => 30, 'max' => 250, 'label' => 'Coffee & pastries per item'],
                'hours' => [
                    0 => ['open' => '09:00:00', 'close' => '19:00:00'],
                    1 => ['open' => '09:00:00', 'close' => '19:00:00'],
                    2 => ['open' => '09:00:00', 'close' => '21:00:00'],
                    3 => ['open' => '09:00:00', 'close' => '21:00:00'],
                    4 => ['open' => '09:00:00', 'close' => '21:00:00'],
                    5 => ['open' => '09:00:00', 'close' => '21:00:00'],
                    6 => ['open' => '09:00:00', 'close' => '21:00:00'],
                ],
                'amenities' => ['wifi' => 'confirmed_no', 'outlets' => 'confirmed_no'],
                'evidence' => 'Verified at Oboza Heritage House garden, 143 Rizal St.; Sun–Mon 9:00 AM–7:00 PM, Tue–Sat 9:00 AM–9:00 PM; no public Wi-Fi/outlets.',
            ],
            'lachis-sans-rival-atbp-cbcf1b' => [
                'extra_cats' => ['dining'],
                'price' => ['unit' => 'per_person', 'min' => 200, 'max' => 500, 'label' => 'Meals & desserts per person'],
                'hours' => [
                    0 => ['closed' => true, 'notes' => 'Closed on Sundays'],
                    1 => ['open' => '10:00:00', 'close' => '18:00:00'],
                    2 => ['open' => '10:00:00', 'close' => '18:00:00'],
                    3 => ['open' => '10:00:00', 'close' => '18:00:00'],
                    4 => ['open' => '10:00:00', 'close' => '18:00:00'],
                    5 => ['open' => '10:00:00', 'close' => '18:00:00'],
                    6 => ['open' => '10:00:00', 'close' => '18:00:00'],
                ],
                'evidence' => 'Verified at Ruby St., Marfori Heights; Mon–Sat 10:00 AM–6:00 PM, Sun closed; meals ₱200–₱500/person.',
            ],
            'seda-abreeza-davao-121cab' => [
                'url' => 'https://www.sedahotels.com',
                'lat' => 7.08955,
                'lng' => 125.61055,
                'price' => ['unit' => 'per_night', 'min' => 4300, 'max' => 8500, 'label' => 'Estimated nightly room rate'],
                'amenities' => ['wifi' => 'confirmed_yes', 'pool' => 'confirmed_yes', 'aircon' => 'confirmed_yes'],
                'evidence' => 'Verified via sedahotels.com & Mapcarta (7.08955, 125.61055); standard rates ₱4,300–₱8,500/night.',
            ],
            'dusit-thani-residence-davao-26d72b' => [
                'extra_cats' => ['stays'],
                'url' => 'https://www.dusit.com/dusitthani-residencedavao',
                'lat' => 7.109293,
                'lng' => 125.650726,
                'price' => ['unit' => 'per_night', 'min' => 6000, 'max' => 12000, 'label' => 'Estimated nightly studio/suite rate'],
                'amenities' => ['wifi' => 'confirmed_yes', 'pool' => 'confirmed_yes', 'aircon' => 'confirmed_yes'],
                'evidence' => 'Verified via dusit.com (7.109293, 125.650726); studios & suites ₱6,000–₱12,000+/night.',
            ],
            'park-inn-by-radisson-davao-33bab5' => [
                'url' => 'https://www.radissonhotels.com',
                'lat' => 7.1085,
                'lng' => 125.6387,
                'price' => ['unit' => 'per_night', 'min' => 4700, 'max' => 8500, 'label' => 'Estimated nightly room rate'],
                'amenities' => ['wifi' => 'confirmed_yes', 'pool' => 'confirmed_yes', 'parking' => 'confirmed_yes', 'aircon' => 'confirmed_yes'],
                'evidence' => 'Verified via radissonhotels.com & booking guides (7.1085, 125.6387); rates ₱4,700–₱8,500/night.',
            ],
            'waterfront-insular-hotel-davao-60b425' => [
                'url' => 'https://tourism.davaocity.gov.ph',
                'lat' => 7.116,
                'lng' => 125.645,
                'price' => ['unit' => 'per_night', 'min' => 4000, 'max' => 6000, 'label' => 'Estimated nightly room rate'],
                'amenities' => ['wifi' => 'confirmed_yes', 'pool' => 'confirmed_yes', 'beachfront' => 'confirmed_yes', 'parking' => 'confirmed_yes'],
                'evidence' => 'Verified via Davao tourism & hotel listings (7.116, 125.645); rates ₱4,000–₱6,000+/night.',
            ],
            'd-bone-collector-museum-307c4e' => [
                'lat' => 7.0617,
                'lng' => 125.6108,
                'price' => ['unit' => 'per_person', 'min' => 150, 'max' => 250, 'label' => 'Museum entrance with short guided tour'],
                'hours' => [
                    0 => ['closed' => true, 'notes' => 'Closed on Sundays'],
                    1 => ['open' => '10:00:00', 'close' => '17:00:00'],
                    2 => ['open' => '10:00:00', 'close' => '17:00:00'],
                    3 => ['open' => '10:00:00', 'close' => '17:00:00'],
                    4 => ['open' => '10:00:00', 'close' => '17:00:00'],
                    5 => ['open' => '10:00:00', 'close' => '17:00:00'],
                    6 => ['open' => '10:00:00', 'close' => '17:00:00'],
                ],
                'evidence' => 'Verified at 76-A San Pedro St. (7.0617, 125.6108); Mon–Sat 10:00 AM–5:00 PM, Sun closed; ₱150–₱250/person.',
            ],
            'san-pedro-cathedral-5b2ff2' => [
                'lat' => 7.06472,
                'lng' => 125.60948,
                'price' => ['unit' => 'free', 'min' => 0, 'max' => 0, 'label' => 'Free entry', 'estimated' => false],
                'media' => [
                    [
                        'file_path' => 'images/destinations/san-pedro-cathedral-1.jpg',
                        'license' => 'cc-by-sa-4.0',
                        'alt_text' => 'San Pedro Cathedral facade in Poblacion District, Davao City',
                        'caption' => 'San Pedro Cathedral, Davao City',
                        'source_url' => 'https://commons.wikimedia.org/wiki/File:San_Pedro_Cathedral_(Poblacion,_Davao_City;_11-25-2021).jpg',
                        'attribution' => 'patrickroque01 (Wikimedia Commons, CC BY-SA 4.0)',
                    ],
                    [
                        'file_path' => 'images/destinations/san-pedro-cathedral-2.jpg',
                        'license' => 'cc-by-sa-4.0',
                        'alt_text' => 'Metropolitan Cathedral of San Pedro in Davao City',
                        'caption' => 'Cathedral exterior and courtyard',
                        'source_url' => 'https://commons.wikimedia.org/wiki/File:San_Pedro_Metropolitan_2_Cathedral_in_Davao_City.jpg',
                        'attribution' => 'Herbertkikoy (Wikimedia Commons, CC BY-SA 4.0)',
                    ],
                ],
                'evidence' => 'Verified via Mapcarta (7.06472, 125.60948) & parish schedules; open daily for prayer and scheduled Masses.',
            ],
            'lon-wa-buddhist-temple-dfeca1' => [
                'lat' => 7.09547,
                'lng' => 125.62070,
                'price' => ['unit' => 'free', 'min' => 0, 'max' => 0, 'label' => 'Free public admission', 'estimated' => false],
                'hours' => $this->dailyHours('07:30:00', '16:00:00'),
                'evidence' => 'Verified via Wikipedia coordinates (7.09547, 125.62070); open daily ~7:30 AM–4:00 PM, free admission.',
            ],
            'poblacion-market-central-eb60fe' => [
                'extra_cats' => ['dining'],
                'lat' => 7.0747,
                'lng' => 125.6111,
                'hours' => $this->dailyHours('09:00:00', '20:00:00'),
                'evidence' => 'Verified at C. Bangoy St. (7.0747, 125.6111); open daily 9:00 AM–8:00 PM.',
            ],
            'jacks-ridge-resort-and-restaurant-01785e' => [
                'extra_cats' => ['dining'],
                'url' => 'https://jacksridgedavao.com',
                'lat' => 7.0664,
                'lng' => 125.5824,
                'price' => ['unit' => 'free', 'min' => 0, 'max' => 0, 'label' => 'Free walk-in entry (pool ₱100; dining priced separately)', 'estimated' => false],
                'hours' => [
                    0 => ['open' => '09:00:00', 'close' => '23:00:00'],
                    1 => ['open' => '09:00:00', 'close' => '22:00:00'],
                    2 => ['open' => '09:00:00', 'close' => '22:00:00'],
                    3 => ['open' => '09:00:00', 'close' => '22:00:00'],
                    4 => ['open' => '09:00:00', 'close' => '22:00:00'],
                    5 => ['open' => '09:00:00', 'close' => '23:00:00'],
                    6 => ['open' => '09:00:00', 'close' => '23:00:00'],
                ],
                'evidence' => 'Verified via jacksridgedavao.com (7.0664, 125.5824); Mon–Thu 9:00 AM–10:00 PM, Fri–Sun 9:00 AM–11:00 PM; free walk-in admission.',
            ],
            'roxas-night-market-5a4a24' => [
                'extra_cats' => ['dining'],
                'url' => 'https://tourism.davaocity.gov.ph',
                'lat' => 7.0714,
                'lng' => 125.6121,
                'price' => ['unit' => 'per_person', 'min' => 50, 'max' => 350, 'label' => 'Street food & grilled meals per person'],
                'hours' => $this->dailyHours('17:00:00', '23:30:00'),
                'media' => [
                    [
                        'file_path' => 'images/destinations/roxas-night-market-1.jpg',
                        'license' => 'cc-by-sa-4.0',
                        'alt_text' => 'Evening food stalls at Roxas Night Market, Davao City',
                        'caption' => 'Roxas Night Market along Roxas Avenue',
                        'source_url' => 'https://commons.wikimedia.org/wiki/File:Roxas_Night_Market_Davao_2026-11-08_I.jpg',
                        'attribution' => 'Wolfgang Hägele (Wikimedia Commons, CC BY-SA 4.0)',
                    ],
                    [
                        'file_path' => 'images/destinations/roxas-night-market-2.jpg',
                        'license' => 'cc-by-sa-4.0',
                        'alt_text' => 'Street food grill stalls at Roxas Night Market',
                        'caption' => 'Local street food and grill vendors',
                        'source_url' => 'https://commons.wikimedia.org/wiki/File:Roxas_Night_Market_Davao_2026-11-08_II.jpg',
                        'attribution' => 'Wolfgang Hägele (Wikimedia Commons, CC BY-SA 4.0)',
                    ],
                ],
                'evidence' => 'Verified along Roxas Avenue (7.0714, 125.6121); open nightly ~5:00 PM–11:30 PM; skewers ₱10–₱30, tuna/meals ₱150–₱350.',
            ],
            'outland-adventure-1088fa' => [
                'extra_cats' => ['recreation'],
                'price' => ['unit' => 'per_person', 'min' => 500, 'max' => 500, 'label' => 'Xcelerator Zipline starting rate'],
                'hours' => [
                    0 => ['open' => '13:00:00', 'close' => '17:00:00'],
                    1 => ['open' => '08:00:00', 'close' => '17:00:00'],
                    2 => ['open' => '08:00:00', 'close' => '17:00:00'],
                    3 => ['open' => '08:00:00', 'close' => '17:00:00'],
                    4 => ['open' => '08:00:00', 'close' => '17:00:00'],
                    5 => ['open' => '08:00:00', 'close' => '17:00:00'],
                    6 => ['open' => '08:00:00', 'close' => '17:00:00'],
                ],
                'evidence' => 'Verified via davaocity.gov.ph & travel guides: Mon–Sat 8:00 AM–5:00 PM, Sun 1:00 PM–5:00 PM; Xcelerator Zipline from ₱500.',
            ],
        ];
    }
}
