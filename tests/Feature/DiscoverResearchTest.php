<?php

namespace Tests\Feature;

use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class DiscoverResearchTest extends TestCase
{
    use RefreshDatabase;

    public function test_disabled_and_out_of_scope_queries_never_contact_provider(): void
    {
        Http::fake();
        config(['services.wikidata.enabled' => false]);
        $this->artisan('lakbay:discover-research davao-city culture')->assertFailed();
        config(['services.wikidata.enabled' => true]);
        $this->artisan('lakbay:discover-research manila culture')->assertFailed();
        $this->artisan('lakbay:discover-research samal-island invalid')->assertFailed();
        Http::assertNothingSent();
    }

    public function test_duplicate_entities_are_previewed_once_without_catalog_writes(): void
    {
        $this->seed(DatabaseSeeder::class);
        DB::table('destinations')->insert([
            'city_id' => DB::table('cities')->where('slug', 'davao-city')->value('id'),
            'primary_category_id' => DB::table('destination_categories')->where('slug', 'culture')->value('id'),
            'official_name' => 'Example Museum Davao',
            'slug' => 'example-museum-davao',
            'is_sample_data' => false,
        ]);
        $before = DB::table('destinations')->count();
        config(['services.wikidata.enabled' => true]);
        $row = ['item' => ['value' => 'http://www.wikidata.org/entity/Q123'],
            'image' => ['value' => 'http://commons.wikimedia.org/wiki/Special:FilePath/Museum%20gate.jpg'], 'name' => ['value' => 'Example museum'], 'point' => ['value' => 'Point(125.6 7.1)']];
        Http::fake(['query.wikidata.org/*' => Http::response(['results' => ['bindings' => [$row, $row]]])]);
        $this->artisan('lakbay:discover-research davao-city culture')
            ->expectsOutputToContain('"raw":2,"unique":1,"matched":1')
            ->expectsOutputToContain('"photo_candidates":["https://commons.wikimedia.org/wiki/File:Museum_gate.jpg"]')
            ->assertSuccessful();
        $this->artisan('lakbay:discover-research davao-city culture')->assertFailed();
        Http::assertSentCount(1);
        $this->assertDatabaseCount('destinations', $before);
    }

    public static function invalidResponses(): array
    {
        return [
            [403, 'Forbidden'], [302, ''], [429, ''], [503, ''],
            [200, 'bad json'], [200, str_repeat(' ', 262145).'{"results":{"bindings":[]}}'],
            [200, '{"results":{"bindings":[{"item":{"value":"https://example.com"}}]}}'],
        ];
    }

    #[DataProvider('invalidResponses')]
    public function test_provider_failures_do_not_import_data(int $status, string $body): void
    {
        config(['services.wikidata.enabled' => true]);
        Http::fake(['*' => Http::response($body, $status, ['Retry-After' => '120'])]);
        $this->artisan('lakbay:discover-research samal-island beaches')->assertFailed();
        Http::assertSentCount(1);
        $this->assertDatabaseCount('destinations', 0);
    }

    public function test_temporary_outage_gets_one_retry(): void
    {
        config(['services.wikidata.enabled' => true]);
        Http::fake(['*' => Http::sequence()->pushStatus(503)->push(['results' => ['bindings' => []]])]);
        $this->artisan('lakbay:discover-research davao-city hotels')->assertSuccessful();
        Http::assertSentCount(2);
    }
}
