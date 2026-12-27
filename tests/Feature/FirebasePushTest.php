<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\FirebasePush;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class FirebasePushTest extends TestCase
{
    use RefreshDatabase;

    public function test_device_registration_requires_authentication_and_is_revoked_on_logout(): void
    {
        config(['services.fcm.credentials' => __FILE__]);
        $route = '/notifications/device';
        $this->postJson($route)->assertUnauthorized();
        $this->deleteJson($route)->assertUnauthorized();
        $user = User::factory()->create();
        $other = User::factory()->create();
        $this->actingAs($user)->postJson($route, ['device' => 'invalid'])->assertUnprocessable();
        $token = str_repeat('a', 64);
        $this->postJson($route, ['device' => $token, 'user_id' => $other->id])->assertNoContent();
        $this->assertDatabaseHas('push_devices', ['user_id' => $user->id]);
        $this->assertNotSame($token, DB::table('push_devices')->value('token'));
        $this->postJson($route, ['device' => str_repeat('b', 64)])->assertNoContent();
        $this->assertDatabaseCount('push_devices', 1);
        $this->deleteJson($route)->assertNoContent();
        $this->assertDatabaseCount('push_devices', 0);
        $this->postJson($route, ['device' => $token])->assertNoContent();
        $this->post('/logout')->assertRedirect();
        $this->assertDatabaseCount('push_devices', 0);
    }

    public function test_sender_uses_private_payload_and_removes_only_unregistered_devices(): void
    {
        config(['services.fcm.credentials' => __FILE__]);
        Http::fakeSequence()->pushStatus(503)->push(['error' => ['details' => [['errorCode' => 'UNREGISTERED']]]], 404);
        $user = User::factory()->create();
        $token = str_repeat('c', 64);
        $this->actingAs($user)->postJson('/notifications/device', ['device' => $token])->assertNoContent();
        $sender = new class extends FirebasePush
        {
            protected function accessToken(): string
            {
                return 'test';
            }
        };
        $sender->send(User::factory()->create()->id);
        Http::assertNothingSent();
        $sender->send($user->id);
        Http::assertSent(fn ($request) => $request['message']['token'] === $token && $request['message']['data'] === ['event' => 'inbox']);
        $this->assertDatabaseCount('push_devices', 1);
        $sender->send($user->id);
        $this->assertDatabaseCount('push_devices', 0);
    }

    public function test_missing_sender_leaves_inbox_available(): void
    {
        config(['services.fcm.credentials' => '/missing-fcm-credentials']);
        $this->actingAs(User::factory()->create())->postJson('/notifications/device', ['device' => str_repeat('d', 64)])->assertStatus(503);
        $this->getJson('/notifications')->assertOk();
    }
}
