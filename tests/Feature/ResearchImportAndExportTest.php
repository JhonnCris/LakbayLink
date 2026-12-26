<?php

namespace Tests\Feature;

use App\Domains\Administration\ResearchCompletenessService;
use App\Domains\Destinations\Models\Destination;
use App\Domains\Discovery\DestinationDiscoveryService;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\MuseumMediaSeeder;
use Database\Seeders\PearlFarmEvidenceSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ResearchImportAndExportTest extends TestCase
{
    use RefreshDatabase;

    private string $tempDir;

    public function test_conflicting_stale_or_ambiguous_references_do_not_change_the_catalog(): void
    {
        $ids = [];
        foreach (['north', 'south'] as $branch) {
            $ids[] = DB::table('destinations')->insertGetId([
                'official_name' => 'Shared Cafe', 'slug' => 'shared-'.$branch,
                'city_id' => DB::table('cities')->where('slug', 'davao-city')->value('id'),
                'primary_category_id' => DB::table('destination_categories')->where('slug', 'cafes')->value('id'),
                'is_sample_data' => false, 'publication_status' => 'draft',
            ]);
        }
        $record = [
            'name' => 'Shared Cafe', 'category' => 'cafes', 'address' => 'Davao City',
            'operating_status' => 'open', 'publication_recommendation' => 'update_existing',
            'sources' => ['https://example.org/branch'],
        ];
        $file = $this->writeJson('branches.json', [
            'schema_version' => '2.0', 'campaign_id' => 'R-initial', 'records' => [
                $record,
                [...$record, 'existing_destination_id' => $ids[0], 'existing_slug' => 'shared-south'],
                [...$record, 'name' => 'Unrelated venue', 'existing_slug' => 'shared-north'],
                [...$record, 'existing_slug' => 'missing', 'name' => 'New venue'],
                [...$record, 'name' => 'No match'],
                [...$record, 'existing_destination_id' => $ids[1], 'existing_slug' => 'shared-south'],
            ],
        ]);
        $report = $this->tempDir.DIRECTORY_SEPARATOR.'branches-report.json';
        $this->artisan('lakbay:import-research', ['file' => $file, '--report' => $report])->assertSuccessful();
        $result = json_decode(file_get_contents($report), true);
        $this->assertSame(5, $result['invalid_records']);
        $this->assertSame(0, $result['inserted']);
        $this->assertDatabaseHas('destinations', ['id' => $ids[0], 'publication_status' => 'draft']);
        $this->assertDatabaseHas('destinations', ['id' => $ids[1], 'publication_status' => 'published']);
    }

    public function test_postgres_import_contention_preserves_the_catalog_and_report_until_retry(): void
    {
        if (DB::connection()->getDriverName() !== 'pgsql') {
            $this->markTestSkipped('Requires PostgreSQL advisory locks.');
        }
        $file = $this->writeJson('overlap.json', ['schema_version' => '2.0', 'records' => [[
            'name' => 'Concurrent import fixture', 'category' => 'cafes', 'address' => 'Davao City',
            'sources' => ['https://example.org/overlap'], 'publication_recommendation' => 'hold',
        ]]]);
        $report = $this->tempDir.DIRECTORY_SEPARATOR.'overlap-report.json';
        $args = ['file' => $file, '--report' => $report];
        config(['database.connections.competing_import' => config('database.connections.pgsql')]);
        $other = DB::connection('competing_import');
        $other->beginTransaction();
        try {
            $other->selectOne("select pg_advisory_xact_lock(hashtext('lakbaylink'), hashtext('import-research'))");
            $this->artisan('lakbay:import-research', $args)->expectsOutputToContain('Another research import')->assertFailed();
            $this->assertDatabaseMissing('destinations', ['official_name' => 'Concurrent import fixture']);
            $this->assertFileDoesNotExist($report);
            $this->artisan('lakbay:import-research', ['file' => $file, '--dry-run' => true])->assertSuccessful();
        } finally {
            $other->rollBack();
            DB::purge('competing_import');
        }
        $this->artisan('lakbay:import-research', $args)->assertSuccessful();
        $this->artisan('lakbay:import-research', $args)->assertSuccessful();
        $this->assertSame(1, DB::table('destinations')->where('official_name', 'Concurrent import fixture')->count());
        $this->assertSame(1, DB::table('source_observations')->where('source_url', 'https://example.org/overlap')->count());
        $this->assertSame(0, json_decode(file_get_contents($report), true)['inserted']);
    }

    public function test_disputed_pin_and_price_are_retained_but_excluded_from_public_results(): void
    {
        $slug = 'pearl-farm-beach-resort-a4c1d3';
        $id = DB::table('destinations')->where('slug', 'pearl-farm-cove-demo')->value('id');
        DB::table('destinations')->where('id', $id)->update([
            'slug' => $slug, 'official_name' => 'Pearl Farm Beach Resort',
            'is_sample_data' => false, 'latitude' => 7.104, 'longitude' => 125.712,
        ]);
        $this->seed(PearlFarmEvidenceSeeder::class);
        $this->seed(PearlFarmEvidenceSeeder::class);
        $this->assertSame(1, DB::table('verification_records')->where('destination_id', $id)->where('status', 'disputed')->count());
        $results = app(DestinationDiscoveryService::class)->search(['q' => 'Pearl Farm Beach Resort']);
        $this->assertSame(1, $results['destinations']->total());
        $this->assertSame([], $results['map_markers']);
        $this->assertNull($results['destinations']->first()->primary_price);
        $this->assertDatabaseHas('destination_prices', ['destination_id' => $id]);
        $this->get('/destinations/'.$slug)->assertOk()->assertSee('Contact the destination for current rates');
    }

    public function test_invalid_paths_and_report_collisions_stop_before_importing(): void
    {
        $input = 'research/reports/reviewed-local-08.json';
        $other = $this->writeJson('unrelated.json', ['keep' => true]);
        foreach ([$input, $other, 'research/exports/test.json', 'research/reports/../test.json', 'research/reports/test.txt'] as $path) {
            $this->artisan('lakbay:import-research', ['file' => $input, '--report' => $path])->assertFailed();
        }
        $this->artisan('lakbay:import-research', ['file' => $input, '--report' => 'research/reports/latest-import.json', '--dry-run' => true])->assertFailed();
        foreach (['package.json', 'research/../package.json', 'research/reports/../reports/reviewed-local-08.json'] as $path) {
            $this->artisan('lakbay:import-research', ['file' => $path])->assertFailed();
        }
        $this->assertJsonStringEqualsJsonString('{"keep":true}', file_get_contents($other));
        $this->assertDatabaseMissing('destinations', ['official_name' => 'Museo Dabawenyo Event Center']);
    }

    public function test_museum_split_preserves_the_original_route_and_moves_only_reviewed_photos(): void
    {
        $slug = 'national-museum-of-the-philippines-davao-museo-dabawenyo-db8e8e';
        $national = DB::table('destinations')->insertGetId([
            'slug' => $slug,
            'city_id' => DB::table('cities')->where('slug', 'davao-city')->value('id'),
            'primary_category_id' => DB::table('destination_categories')->where('slug', 'culture')->value('id'),
            'official_name' => 'National Museum of the Philippines – Davao & Museo Dabawenyo',
            'publication_status' => 'published', 'verification_status' => 'verified', 'is_sample_data' => false,
        ]);
        DB::table('media_licenses')->insert(['code' => 'cc-by-sa-4.0', 'name' => 'CC BY-SA 4.0', 'license_url' => 'https://creativecommons.org/licenses/by-sa/4.0/']);
        $photo = DB::table('destination_media')->insertGetId([
            'destination_id' => $national,
            'file_path' => 'images/destinations/national-museum-davao-1.jpg',
            'source_url' => 'https://commons.wikimedia.org/wiki/File:Museo_Dabawenyo,_Exhibits,_August_2026-_07.jpg',
            'alt_text' => 'Gallery',
        ]);
        for ($i = 0; $i < 2; $i++) {
            $this->artisan('lakbay:import-research', ['file' => 'research/reports/reviewed-local-08.json'])->assertSuccessful();
            $this->seed(MuseumMediaSeeder::class);
        }
        $city = DB::table('destinations')->where('official_name', 'Museo Dabawenyo Event Center')->sole();
        $this->assertDatabaseHas('destination_media', ['id' => $photo, 'destination_id' => $city->id]);
        $this->assertSame(2, DB::table('destination_media')->where('destination_id', $city->id)->count());
        $this->assertSame([1, 2, 3, 4, 5, 6], DB::table('operating_hours')->where('destination_id', $city->id)->orderBy('day_of_week')->pluck('day_of_week')->all());
        $this->get('/destinations/'.$slug)->assertOk()->assertDontSee('Herbertkikoy');
        $this->get('/destinations/'.$city->slug)->assertOk()->assertSee('Herbertkikoy')->assertSee('https://creativecommons.org/licenses/by-sa/4.0/')->assertSee('Museo_Dabawenyo,_Exhibits')
            ->assertSee('national-museum-davao-1.details.webp')->assertSee('Display copies resized');
        $this->get('/explore?q=Museo+Dabawenyo')->assertSee('national-museum-davao-1.cards.webp');
    }

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        $this->tempDir = base_path('research/reports/lakbay_research_test_'.uniqid());
        mkdir($this->tempDir, 0775, true);
    }

    protected function tearDown(): void
    {
        if (isset($this->tempDir) && is_dir($this->tempDir)) {
            $files = glob($this->tempDir.DIRECTORY_SEPARATOR.'*') ?: [];
            foreach ($files as $file) {
                @unlink($file);
            }
            @rmdir($this->tempDir);
        }
        parent::tearDown();
    }

    public function test_import_rejects_invalid_ranges_before_any_writes(): void
    {
        $rows = [];
        foreach ([['coordinates' => ['lat' => 7]], ['coordinates' => ['lat' => 91, 'lng' => 125]],
            ['prices' => [['min' => -1]]], ['prices' => [['min' => 30, 'max' => 20]]],
            ['prices' => [['min' => 100000000]]], ['prices' => [['min' => 5, 'currency' => 'USD']]]] as $index => $fields) {
            $rows[] = $fields + ['name' => "Invalid range {$index}", 'category' => 'cafes', 'address' => 'Davao City', 'sources' => ['https://example.org/cafe']];
        }
        $file = $this->writeJson('ranges.json', ['schema_version' => '2.0', 'records' => $rows]);
        foreach ([true, false] as $preview) {
            $this->artisan('lakbay:import-research', ['file' => $file, '--dry-run' => $preview])
                ->expectsOutputToContain('"invalid_records": 6')->assertSuccessful();
        }
        $this->assertFalse(Destination::where('official_name', 'like', 'Invalid range%')->exists());
    }

    public function test_postgres_catalog_checks_can_be_reversed_and_reapplied(): void
    {
        if (DB::connection()->getDriverName() !== 'pgsql') {
            $this->markTestSkipped('PostgreSQL check constraints');
        }
        $this->assertSame('lakbaylink_test', DB::connection()->getDatabaseName());
        $migration = require database_path('migrations/2026_12_26_041249_enforce_catalog_coordinate_and_price_ranges.php');
        $migration->down();
        $migration->up();
        foreach (['update destinations set latitude=91', 'update destinations set longitude=null, latitude=7',
            'update destination_prices set amount_min_php=-1', 'update destination_prices set amount_max_php=1, amount_min_php=2'] as $sql) {
            try {
                DB::transaction(fn () => DB::statement($sql));
                $this->fail('Invalid range accepted');
            } catch (QueryException $error) {
                $this->assertSame('23514', $error->errorInfo[0]);
            }
        }
    }

    public function test_import_rejects_city_conflicts_before_inserting_or_updating(): void
    {
        $record = [
            'name' => 'City Boundary Cafe',
            'category' => 'cafes',
            'address' => 'Davao City',
            'city' => 'davao-city',
            'sources' => ['https://example.com/cafe'],
            'publication_recommendation' => 'hold',
        ];
        $file = $this->writeJson('cities.json', ['schema_version' => '2.0', 'records' => [
            $record,
            [...$record, 'name' => 'Unsupported', 'city' => 'cebu-city'],
            [...$record, 'name' => 'Mismatch', 'city' => 'samal-island'],
            [...$record, 'city' => 'samal-island', 'address' => 'Island Garden City of Samal'],
        ]]);

        $this->artisan('lakbay:import-research', ['file' => $file])->assertExitCode(0);

        $this->assertDatabaseHas('destinations', ['official_name' => $record['name'], 'address_line' => 'Davao City']);
        $this->assertDatabaseMissing('destinations', ['official_name' => 'Unsupported']);
        $this->assertDatabaseMissing('destinations', ['official_name' => 'Mismatch']);
    }

    public function test_only_open_current_campaign_candidates_can_publish(): void
    {
        $record = [
            'category' => 'hotels',
            'address' => 'Davao City',
            'sources' => ['https://example.com/hotel'],
            'publication_recommendation' => 'eligible',
            'evidence_level' => 'operator website',
        ];
        foreach (['R-initial', 'future'] as $campaign) {
            $file = $this->writeJson($campaign.'.json', [
                'schema_version' => '2.0',
                'campaign_id' => $campaign,
                'records' => [
                    [...$record, 'name' => $campaign.' Open', 'operating_status' => 'open'],
                    [...$record, 'name' => $campaign.' Unknown', 'operating_status' => 'unconfirmed'],
                    [...$record, 'name' => $campaign.' Missing'],
                ],
            ]);
            $this->artisan('lakbay:import-research', ['file' => $file])->assertExitCode(0);
        }

        $this->assertDatabaseHas('destinations', ['official_name' => 'R-initial Open', 'publication_status' => 'published']);
        $this->travel(2)->days();
        $replay = $this->writeJson('replay.json', [
            'schema_version' => '2.0',
            'research_date' => now()->subDays(2)->toDateString(),
            'campaign_id' => 'R-initial',
            'records' => [[...$record, 'name' => 'R-initial Open', 'operating_status' => 'open']],
        ]);
        $verifiedAt = DB::table('destinations')->where('official_name', 'R-initial Open')->value('last_verified_at');
        $this->artisan('lakbay:import-research', ['file' => $replay])->assertExitCode(0);
        $this->assertDatabaseHas('destinations', ['official_name' => 'R-initial Open', 'last_verified_at' => $verifiedAt]);
        $this->travelBack();
        $update = $this->writeJson('update.json', [
            'schema_version' => '2.0',
            'campaign_id' => 'future',
            'records' => [[...$record, 'name' => 'R-initial Open', 'address' => 'Unreviewed address, Davao City']],
        ]);
        $this->artisan('lakbay:import-research', ['file' => $update])->assertExitCode(0);
        $this->assertDatabaseHas('destinations', ['official_name' => 'R-initial Open', 'address_line' => 'Davao City']);
        foreach (['R-initial Unknown', 'R-initial Missing', 'future Open', 'future Unknown', 'future Missing'] as $name) {
            $this->assertDatabaseHas('destinations', [
                'official_name' => $name,
                'publication_status' => 'draft',
                'verification_status' => 'unverified',
                'published_at' => null,
            ]);
        }
    }

    public function test_visit_notes_are_additive_and_do_not_confirm_accessibility(): void
    {
        $record = [
            'name' => 'Gallery fixture', 'category' => 'culture', 'address' => 'Davao City',
            'sources' => ['https://example.org/gallery'], 'publication_recommendation' => 'eligible',
            'operating_status' => 'open', 'transportation' => 'East entrance by bus.',
            'accessibility' => ['Steps to the entrance.', 'Steps to the entrance.'],
        ];
        $batch = ['schema_version' => '2.0', 'campaign_id' => 'R-initial'];
        foreach ([$record, [...$record, 'publication_recommendation' => 'enrich_only', 'transportation' => 'West entrance.', 'visitor_policies' => ['No flash photography.']]] as $entry) {
            $file = $this->writeJson('gallery.json', [...$batch, 'records' => [$entry]]);
            $this->artisan('lakbay:import-research', ['file' => $file])->assertSuccessful();
        }
        $place = DB::table('destinations')->where('official_name', 'Gallery fixture')->sole();
        $this->assertSame('Steps to the entrance.', $place->accessibility_notes);
        $this->assertDatabaseMissing('destination_amenities', ['destination_id' => $place->id]);
        $this->get('/destinations/'.$place->slug)->assertOk()->assertSee('Steps to the entrance.')
            ->assertSee('East entrance by bus.')->assertSee('No flash photography.');
    }

    public function test_government_evidence_is_not_an_establishment_website(): void
    {
        $file = $this->writeJson('park.json', [
            'schema_version' => '2.0',
            'campaign_id' => 'R-initial',
            'records' => [[
                'name' => 'Example public garden',
                'category' => 'nature',
                'address' => 'Davao City',
                'sources' => ['https://example.com/travel', 'https://davaocity.gov.ph/example'],
                'evidence_level' => 'government directory and booking partner',
                'publication_recommendation' => 'eligible',
                'operating_status' => 'open',
            ]],
        ]);
        $this->artisan('lakbay:import-research', ['file' => $file])->assertExitCode(0);
        $this->assertDatabaseHas('destinations', ['official_name' => 'Example public garden', 'official_website_url' => null]);
        $this->assertDatabaseHas('information_sources', [
            'name' => 'Secondary Research Batch (park.json)',
            'source_type' => 'secondary',
            'reliability_tier' => 'standard',
        ]);
        $this->assertDatabaseHas('source_observations', [
            'source_url' => 'https://davaocity.gov.ph/example',
            'information_source_id' => DB::table('information_sources')->where('name', 'Government Research Batch (park.json)')->value('id'),
        ]);
    }

    public function test_dry_run_validates_without_persisting_records(): void
    {
        $file = $this->writeJson('dry-run.json', [
            'schema_version' => '2.0',
            'research_date' => '2026-12-25',
            'records' => [
                [
                    'name' => 'Test Dry Run Cafe',
                    'category' => 'cafes',
                    'address' => 'Poblacion, Davao City, Philippines',
                    'sources' => ['https://example.com/dry-run-cafe'],
                    'evidence_level' => 'operator website',
                    'publication_recommendation' => 'eligible',
                ],
            ],
        ]);

        $initialCount = DB::table('destinations')->where('is_sample_data', false)->count();

        $this->artisan('lakbay:import-research', [
            'file' => $file,
            '--dry-run' => true,
        ])->assertExitCode(0);

        $this->assertSame($initialCount, DB::table('destinations')->where('is_sample_data', false)->count());
    }

    public function test_import_handles_idempotency_discovery_leads_media_manifest_and_enrich_only(): void
    {
        $catId = DB::table('destination_categories')->where('slug', 'nature')->value('id');
        $cityId = DB::table('cities')->where('slug', 'davao-city')->value('id');

        $parkId = DB::table('destinations')->insertGetId([
            'city_id' => $cityId,
            'primary_category_id' => $catId,
            'official_name' => 'Test People Park',
            'slug' => 'test-people-park',
            'address_line' => 'Davao City',
            'publication_status' => 'published',
            'verification_status' => 'verified',
            'operating_status' => 'open',
            'is_sample_data' => false,
            'published_at' => now(),
            'last_verified_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('operating_hours')->insert([
            'destination_id' => $parkId,
            'day_of_week' => 1,
            'opens_at' => '05:00:00',
            'closes_at' => '21:00:00',
            'is_closed' => false,
            'is_24_hours' => false,
        ]);

        $reportPath = $this->tempDir.DIRECTORY_SEPARATOR.'report.json';
        $file = $this->writeJson('batch-v2.json', [
            'schema_version' => '2.0',
            'campaign_id' => 'R-initial',
            'research_date' => '2026-12-25',
            'records' => [
                [
                    'name' => 'Unsourced Lead Place',
                    'category' => 'recreation',
                    'address' => 'Davao City, Philippines',
                    'sources' => [],
                    'publication_recommendation' => 'hold',
                ],
                [
                    'existing_destination_id' => $parkId,
                    'name' => 'Test People Park',
                    'category' => 'nature',
                    'sources' => ['https://tourism.davaocity.gov.ph/test-park'],
                    'evidence_level' => 'government tourism profile',
                    'prices' => [
                        ['min' => 0, 'max' => 0, 'currency' => 'PHP', 'unit' => 'admission', 'qualification' => 'Free entrance'],
                    ],
                    'hours' => ['days' => 'daily', 'opens' => '13:00', 'closes' => '22:00'],
                    'publication_recommendation' => 'enrich_only',
                ],
                [
                    'name' => 'Menu Observation Cafe',
                    'category' => 'cafes',
                    'address' => 'Penaplata, Samal, Philippines',
                    'sources' => ['https://example.com/menu-cafe'],
                    'evidence_level' => 'operator website',
                    'pricing_observations' => [
                        ['item' => 'Americano', 'amount_php' => 95, 'unit' => 'per menu item'],
                    ],
                    'opening_hours' => ['morning' => '07:00-11:00', 'evening' => '16:00-22:00'],
                    'amenities' => ['air conditioning', 'Wi-Fi'],
                    'publication_recommendation' => 'eligible',
                ],
            ],
            'media_manifest' => [
                [
                    'target' => 'Test People Park',
                    'scope' => 'destination',
                    'source_url' => 'https://commons.wikimedia.org/wiki/File:Test.jpg',
                    'author' => 'Tester',
                    'license' => 'CC BY-SA 4.0',
                    'license_url' => 'https://creativecommons.org/licenses/by-sa/4.0/',
                ],
            ],
        ]);

        $this->artisan('lakbay:import-research', [
            'file' => $file,
            '--report' => $reportPath,
        ])->assertExitCode(0);

        $report = json_decode((string) file_get_contents($reportPath), true);
        $this->assertSame(1, $report['discovery_leads_skipped']);
        $this->assertSame(1, $report['inserted']);
        $this->assertSame(1, $report['enriched_only']);
        $this->assertSame(1, $report['media_manifest_items']);

        $this->assertDatabaseMissing('destinations', ['official_name' => 'Unsourced Lead Place']);

        $hour = DB::table('operating_hours')->where('destination_id', $parkId)->where('day_of_week', 1)->first();
        $this->assertSame('05:00:00', $hour->opens_at);

        $freePrice = DB::table('destination_prices')->where('destination_id', $parkId)->first();
        $this->assertNotNull($freePrice);
        $this->assertSame('0.00', number_format((float) $freePrice->amount_min_php, 2, '.', ''));
        $this->assertFalse((bool) $freePrice->is_estimated);

        $cafeId = DB::table('destinations')->where('official_name', 'Menu Observation Cafe')->value('id');
        $this->assertNotNull($cafeId);
        $this->assertDatabaseMissing('operating_hours', ['destination_id' => $cafeId]);
        $this->assertStringContainsString('morning: 07:00-11:00',
            DB::table('verification_records')->where('destination_id', $cafeId)->value('evidence_notes'));
        $this->assertStringContainsString('Americano: PHP 95 per menu item',
            DB::table('verification_records')->where('destination_id', $cafeId)->value('evidence_notes'));
        $this->assertSame(0, DB::table('destination_prices')->where('destination_id', $cafeId)->count());
        $this->assertSame(2, DB::table('destination_amenities')->where('destination_id', $cafeId)->count());

        $this->artisan('lakbay:import-research', [
            'file' => $file,
            '--dry-run' => true,
            '--report' => $reportPath,
        ])->assertExitCode(0);
        $preview = json_decode((string) file_get_contents($reportPath), true);
        $this->assertSame(0, $preview['observations_added']);

        // Second run must be idempotent
        $this->artisan('lakbay:import-research', [
            'file' => $file,
            '--report' => $reportPath,
        ])->assertExitCode(0);

        $secondReport = json_decode((string) file_get_contents($reportPath), true);
        $this->assertSame(0, $secondReport['inserted']);
        $this->assertSame(0, $secondReport['published']);
        $this->assertSame(0, $secondReport['observations_added']);
    }

    public function test_split_service_is_not_reported_as_continuous_opening_hours(): void
    {
        $schedule = '11:00-14:00 and 17:00-21:00 daily';
        $file = $this->writeJson('split.json', [
            'schema_version' => '2.0',
            'campaign_id' => 'R-initial',
            'records' => [[
                'name' => 'Split Service',
                'category' => 'dining',
                'address' => 'Davao City',
                'sources' => ['https://example.com/split'],
                'publication_recommendation' => 'eligible',
                'operating_status' => 'open',
                'opening_hours' => $schedule,
            ]],
        ]);
        $this->artisan('lakbay:import-research', ['file' => $file])->assertExitCode(0);
        $id = DB::table('destinations')->where('official_name', 'Split Service')->value('id');
        $this->assertDatabaseMissing('operating_hours', ['destination_id' => $id]);
        $this->assertStringContainsString($schedule, DB::table('verification_records')->where('destination_id', $id)->value('evidence_notes'));
    }

    public function test_held_evidence_cannot_change_public_listing_fields(): void
    {
        $place = DB::table('destinations')->where('slug', 'kapewenos-roastery-demo')->first();
        DB::table('destinations')->where('id', $place->id)->update(['is_sample_data' => false]);
        $snapshot = function () use ($place): array {
            $rows = [DB::table('destinations')->find($place->id)];
            foreach (['destination_amenities', 'destination_prices', 'operating_hours'] as $table) {
                $rows[] = DB::table($table)->where('destination_id', $place->id)->get()->all();
            }

            return $rows;
        };
        $before = $snapshot();
        $file = $this->writeJson('held.json', [
            'schema_version' => '2.0', 'campaign_id' => 'R-initial',
            'records' => [[
                'name' => $place->official_name, 'category' => 'cafes',
                'publication_recommendation' => 'hold', 'operating_status' => 'open',
                'sources' => ['https://example.org/unconfirmed'], 'contact' => ['email' => 'pending@example.org'],
                'address' => 'Unconfirmed new site, Davao City', 'review' => 'Possible relocation',
                'accessibility' => ['Unconfirmed'], 'visitor_policies' => ['Unconfirmed'], 'transportation' => 'Unconfirmed',
                'amenities' => ['pool'], 'prices' => [['min' => 123, 'unit' => 'per_person']],
                'hours' => ['days' => 'daily', 'opens' => '01:00', 'closes' => '02:00'],
            ]],
        ]);
        $this->artisan('lakbay:import-research', ['file' => $file])->assertSuccessful();
        $this->assertEquals($before, $snapshot());
        $this->assertDatabaseHas('source_observations', ['destination_id' => $place->id, 'review_status' => 'pending', 'source_url' => 'https://example.org/unconfirmed']);
    }

    public function test_lookalike_domain_hold_preserves_existing_published_destination(): void
    {
        $catId = DB::table('destination_categories')->where('slug', 'beaches')->value('id');
        $cityId = DB::table('cities')->where('slug', 'samal-island')->value('id');

        $resortId = DB::table('destinations')->insertGetId([
            'city_id' => $cityId,
            'primary_category_id' => $catId,
            'official_name' => 'Pearl Farm Beach Resort',
            'slug' => 'pearl-farm-beach-resort-test',
            'official_website_url' => 'https://official.example.com/',
            'publication_status' => 'published',
            'verification_status' => 'verified',
            'operating_status' => 'open',
            'is_sample_data' => false,
            'published_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $file = $this->writeJson('lookalike.json', [
            'schema_version' => 'consolidated-1',
            'research_date' => '2026-12-25',
            'new_research' => [
                'campaign_id' => 'R-initial',
                'records' => [
                    [
                        'name' => 'Pearl Farm Beach Resort',
                        'category' => 'beaches',
                        'address' => 'Samal, Philippines',
                        'sources' => ['https://www.lookalike-resort.example/'],
                        'publication_recommendation' => 'hold',
                        'notes' => 'First domain repeats Discovery Samal content; do not import their booking links or contacts until operator identity established.',
                    ],
                ],
            ],
        ]);

        $this->artisan('lakbay:import-research', ['file' => $file])->assertExitCode(0);

        $resort = DB::table('destinations')->where('id', $resortId)->first();
        $this->assertSame('published', $resort->publication_status);
        $this->assertSame('https://official.example.com/', $resort->official_website_url);
        $this->assertTrue(
            DB::table('verification_records')->where('destination_id', $resortId)->where('status', 'disputed')->exists()
        );
    }

    public function test_export_research_backlog_excludes_sample_and_user_data(): void
    {
        $catId = DB::table('destination_categories')->where('slug', 'dining')->value('id');
        $cityId = DB::table('cities')->where('slug', 'davao-city')->value('id');

        DB::table('destinations')->insert([
            'city_id' => $cityId,
            'primary_category_id' => $catId,
            'official_name' => 'Real Exportable Bistro',
            'official_website_url' => 'https://tourism.davaocity.gov.ph/',
            'slug' => 'real-exportable-bistro',
            'address_line' => 'Davao City',
            'publication_status' => 'published',
            'verification_status' => 'verified',
            'operating_status' => 'open',
            'is_sample_data' => false,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $place = Destination::where('slug', 'real-exportable-bistro')->firstOrFail();
        $this->assertNull($place->safe_website_url);
        DB::table('destination_prices')->insert([
            'destination_id' => $place->id, 'price_unit_id' => DB::table('price_units')->value('id'),
            'amount_min_php' => 100, 'is_estimated' => true, 'last_verified_at' => now(),
        ]);
        $metrics = app(ResearchCompletenessService::class)->buildDashboard()['metrics'];
        $this->assertSame(0, $metrics['confirmed_pricing']);
        $this->assertSame(1, $metrics['estimated_pricing']);
        $this->assertSame(0, $metrics['official_website']);
        $this->artisan('lakbay:export-research-backlog', [
            '--output-dir' => $this->tempDir,
        ])->assertExitCode(0);

        $snapshot = json_decode((string) file_get_contents($this->tempDir.DIRECTORY_SEPARATOR.'catalog_snapshot.json'), true);
        $backlog = json_decode((string) file_get_contents($this->tempDir.DIRECTORY_SEPARATOR.'research_backlog.json'), true);
        $gaps = json_decode((string) file_get_contents($this->tempDir.DIRECTORY_SEPARATOR.'coverage_gaps.json'), true);

        $this->assertTrue($snapshot['excludes_sample_data']);
        $this->assertTrue($snapshot['excludes_private_user_data']);
        $this->assertSame(1, $snapshot['total_real_destinations']);
        $this->assertSame('Real Exportable Bistro', $snapshot['destinations'][0]['official_name']);
        $this->assertSame(1, $backlog['total_active_backlog_items']);
        $this->assertNull($snapshot['destinations'][0]['official_website_url']);
        foreach (['confirmed_pricing', 'estimated_pricing', 'official_website'] as $field) {
            $this->assertSame($metrics[$field], $gaps['completeness_summary'][$field]);
        }
        $this->assertSame(125, $gaps['total_planning_target']);
        $this->assertSame(1, $gaps['total_published']);
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function writeJson(string $name, array $payload): string
    {
        $path = $this->tempDir.DIRECTORY_SEPARATOR.$name;
        file_put_contents($path, json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));

        return $path;
    }
}
