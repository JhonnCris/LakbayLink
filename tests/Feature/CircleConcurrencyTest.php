<?php

namespace Tests\Feature;

use App\Http\Controllers\CircleController;
use App\Http\Controllers\CircleLocationController;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Concurrency;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

class CircleConcurrencyTest extends TestCase
{
    public static function submit(int $id, string $action, array $data): int
    {
        if (! app()->environment('testing') || config('database.default') !== 'pgsql' || ! in_array(config('database.connections.pgsql.host'), ['127.0.0.1', 'localhost', '::1'], true) || DB::selectOne('select current_database() as name')->name !== 'lakbaylink_test') {
            throw new \RuntimeException('Unsafe concurrent test configuration');
        }
        $request = Request::create('/circles', 'POST', [], [], [], ['HTTP_ACCEPT' => 'application/json', 'CONTENT_TYPE' => 'application/json'], json_encode($data, JSON_THROW_ON_ERROR));
        $request->setUserResolver(fn (): User => User::findOrFail($id));
        $controller = $action === 'accept' ? new CircleController : new CircleLocationController;
        try {
            return $controller->change($request, $action)->getStatusCode();
        } catch (HttpException $error) {
            return $error->getStatusCode();
        }
    }

    public function test_concurrent_acceptance_updates_and_stop_on_postgres(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            $this->markTestSkipped('Requires isolated PostgreSQL processes.');
        }
        $this->artisan('migrate', ['--no-interaction' => true])->assertSuccessful();
        [$owner,$member] = User::factory()->count(2)->create();
        try {
            $this->actingAs($owner)->postJson('/circles/create', ['name' => 'Concurrency'])->assertOk();
            $circle = DB::table('circles')->where('owner_id', $owner->id)->value('id');
            $code = $this->postJson('/circles/invite', ['circle' => $circle, 'email' => $member->email])->json('code');
            $id = $member->id;
            $accept = static fn (): int => CircleConcurrencyTest::submit($id, 'accept', ['code' => $code]);
            $results = Concurrency::run([$accept, $accept]);
            $this->assertEqualsCanonicalizing([200, 404], $results);
            $position = ['latitude' => 7.01, 'longitude' => 125.5, 'accuracy' => 800, 'approximate' => true, 'circle' => $circle];
            $sample = now()->getTimestampMs() - 12000;
            $key = $this->actingAs($member)->postJson('/circles/locations/start', $position + ['minutes' => 15, 'sample' => $sample, 'consent' => true, 'adult' => true, 'audience' => DB::table('circle_members')->where('circle_id', $circle)->max('id')])->assertOk()->json('key');
            $fix = $position + ['key' => $key];
            $updates = Concurrency::run([
                static fn (): int => CircleConcurrencyTest::submit($id, 'update', ['sample' => $sample + 1000] + $fix),
                static fn (): int => CircleConcurrencyTest::submit($id, 'update', ['sample' => $sample + 2000] + $fix),
            ]);
            $this->assertContains($updates[0], [200, 409]);
            $this->assertSame(200, $updates[1]);
            $this->assertSame($sample + 2000, $this->getJson('/circles/locations')->json('locations.0.sample'));
            $stop = Concurrency::run([
                static fn (): int => CircleConcurrencyTest::submit($id, 'stop', ['circle' => $circle]),
                static fn (): int => CircleConcurrencyTest::submit($id, 'update', ['sample' => $sample + 3000] + $fix),
            ]);
            $this->assertSame(200, $stop[0]);
            $this->assertContains($stop[1], [200, 409]);
            $this->getJson('/circles/locations')->assertJsonCount(0, 'locations');
        } finally {
            $member->delete();
            $owner->delete();
        }
    }
}
