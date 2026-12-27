<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InterfaceRefinementTest extends TestCase
{
    use RefreshDatabase;

    public function test_individual_receipts_are_private_and_do_not_mark_another_account(): void
    {
        $first = User::factory()->create();
        $second = User::factory()->create();
        $panel = $this->actingAs($first)->get('/notifications?panel=1')
            ->assertOk()->assertHeader('X-Inbox-Account', (string) $first->id)->assertSee('Email verified');
        $this->assertSame(1, preg_match('/name="notice" value="([a-f0-9]{64})"/', $panel->getContent(), $matches));
        $this->postJson('/notifications/read', ['notice' => $matches[1]])->assertNoContent();
        $this->getJson('/notifications')->assertJsonPath('count', 0);
        $this->actingAs($second)->postJson('/notifications/read', ['notice' => $matches[1]])->assertNotFound();
        $this->getJson('/notifications')->assertJsonPath('count', 1);
    }

    public function test_edit_changes_only_own_name_and_keeps_security_fields_private(): void
    {
        $this->get('/profile')->assertRedirect('/login');
        $user = User::factory()->create();
        $this->actingAs($user)->patch('/profile', ['name' => 'Mia', 'email' => 'other@example.test', 'founder_portrait' => true])->assertRedirect('/profile');
        $this->assertSame('Mia', $user->fresh()->name);
        $this->assertSame($user->email, $user->fresh()->email);
        $this->assertNull($user->fresh()->founder_portrait);
        $this->get('/profile')->assertDontSee('founder.webp')->assertSee('Mia');
        $this->patch('/profile', ['name' => '  '])->assertSessionHasErrors('name');
    }

    public function test_history_is_private_to_each_member_and_removal_is_scoped(): void
    {
        $this->get('/recent')->assertRedirect('/login');
        $user = User::factory()->create();
        $key = 'recent_places.'.$user->id;
        $this->actingAs($user)->withSession([$key => [2, 3], 'recent_places.9999' => [4]])
            ->delete('/recent/2')->assertSessionHas($key, [3]);
        $this->delete('/recent')->assertSessionHas($key, [])->assertSessionHas('recent_places.9999', [4]);
    }
}
