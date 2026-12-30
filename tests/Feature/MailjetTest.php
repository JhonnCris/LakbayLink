<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Symfony\Component\Mailer\Exception\TransportException;
use Symfony\Component\Mailer\Transport\Smtp\EsmtpTransport;
use Tests\TestCase;

class MailjetTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Http::preventStrayRequests();
        config([
            'mail.default' => 'mailjet',
            'mail.mailers.mailjet.username' => 'dummy',
            'mail.mailers.mailjet.password' => 'dummy',
            'mail.from' => ['address' => 'accounts@example.test', 'name' => 'LakbayLink'],
        ]);
    }

    public function test_registration_requires_adult_confirmation_before_collecting_account_details(): void
    {
        $input = ['name' => 'Traveler', 'email' => 'private@example.test', 'password' => 'Example123!', 'password_confirmation' => 'Example123!'];
        foreach ([[], ['adult' => '0'], ['adult' => 'no', 'business_owner' => 1], ['adult' => ['1']]] as $choice) {
            $this->post('/register', $choice + $input)->assertRedirect('/register')
                ->assertSessionHasErrors('adult')->assertSessionMissing('_old_input');
        }
        $this->assertDatabaseMissing('users', ['email' => $input['email']]);
        Http::assertNothingSent();
    }

    public function test_verification_resend_and_password_recovery(): void
    {
        Http::fake(['https://api.mailjet.com/v3.1/send' => Http::response(['Messages' => [['Status' => 'success']]])]);
        $email = 'traveler@example.test';
        $credentials = ['email' => $email, 'password' => 'Example123!', 'password_confirmation' => 'Example123!'];
        $this->get('/login?intended='.urlencode(url('/').'.example.test/'))->assertSessionMissing('url.intended');
        foreach ([false, true] as $owner) {
            $this->post('/register', ['name' => 'Traveler', 'adult' => 1, 'business_owner' => $owner] + $credentials)
                ->assertRedirect(route('login'))->assertSessionHas('status', __('lakbay.auth.registration_received'));
            $this->assertGuest();
        }
        $this->post('/login', $credentials)->assertRedirect(route('account'));
        $this->get('/account')->assertOk()->assertSee(route('verification.send'));
        $this->get('/business')->assertForbidden();
        Http::assertSentCount(1);
        $this->post('/email/verification-notification')->assertRedirect();
        Http::assertSentCount(2);
        $this->assertDatabaseHas('audit_logs', ['action' => 'mailjet.accepted', 'changes' => null]);
        $request = Http::recorded()[1][0];
        $this->assertTrue($request->hasHeader('Authorization', 'Basic '.base64_encode('dummy:dummy')));
        $message = $request['Messages'][0];
        $this->assertSame(config('mail.from.address'), $message['From']['Email']);
        $this->assertSame('LakbayLink', $message['From']['Name']);
        $this->assertSame($email, $message['To'][0]['Email']);
        $this->assertSame(1, preg_match('~https?://[^\s<>"]+/email/verify/[^\s<>"]+~', $message['TextPart'], $match));
        $this->assertStringContainsString('LakbayLink</a>', $message['HTMLPart']);
        $this->assertStringNotContainsString('Laravel Logo', $message['HTMLPart']);
        $link = $match[0];
        $this->assertStringStartsWith(url('/email/verify').'/', $link);
        $this->get($link.'x')->assertForbidden();
        $this->travel(61)->minutes();
        $this->get($link)->assertForbidden();
        $this->travelBack();
        $this->get($link)->assertRedirect(route('account'));
        $this->get('/account')->assertOk()->assertDontSee(route('verification.send'));
        $this->post('/logout');
        $this->post('/forgot-password', compact('email'))->assertSessionHas('status');
        Http::assertSentCount(3);
        $body = Http::recorded()[2][0]['Messages'][0]['TextPart'];
        $this->assertSame(1, preg_match('~/reset-password/([a-zA-Z0-9]+)~', $body, $match));
        $token = $match[1];
        $this->assertStringContainsString(route('password.reset', compact('token', 'email')), $body);
        foreach ([$email, 'absent@example.test'] as $address) {
            $this->post('/reset-password', ['token' => 'invalid', 'email' => $address] + $credentials)
                ->assertSessionHasErrors(['email' => __('passwords.token')]);
        }
        $this->travel(61)->minutes();
        $this->post('/reset-password', compact('token') + $credentials)->assertSessionHasErrors('email');
        $this->travelBack();
        $this->post('/reset-password', compact('token') + $credentials)->assertRedirect(route('login'));
        $this->assertSame(3, \DB::table('analytics_events')->where('event_type', 'email_sent')->count());
    }

    public function test_provider_rejection_is_not_counted_as_success(): void
    {
        Http::fake(['*' => Http::response(['Messages' => [['Status' => 'error']]])]);
        $user = User::factory()->unverified()->create();
        try {
            $user->sendEmailVerificationNotification();
            $this->fail('Expected rejection');
        } catch (TransportException $e) {
            $this->assertSame('Mailjet did not confirm submission.', $e->getMessage());
        }
        $this->assertDatabaseHas('analytics_events', ['event_type' => 'email_failed']);
        $this->assertDatabaseMissing('analytics_events', ['event_type' => 'email_sent']);
    }

    public function test_recovery_and_resend_handle_transport_failure_without_disclosing_accounts(): void
    {
        Http::fake(['*' => Http::response([], 503)]);
        $user = User::factory()->unverified()->create();
        foreach ([$user->email, 'missing@example.test', $user->email] as $email) {
            $this->from('/forgot-password')->post('/forgot-password', compact('email'))
                ->assertRedirect('/forgot-password')->assertSessionHasNoErrors()
                ->assertSessionHas('status', __('lakbay.auth.reset_requested'));
        }
        Http::assertSentCount(1);
        $this->actingAs($user)->from('/account')->post('/email/verification-notification')
            ->assertRedirect('/account')->assertSessionHas('status', __('lakbay.auth.verification_failed'));
        $this->assertFalse($user->refresh()->hasVerifiedEmail());
        $this->assertDatabaseHas('audit_logs', ['action' => 'mailjet.failed', 'changes' => null]);
        $this->assertDatabaseMissing('analytics_events', ['event_type' => 'email_sent']);
    }

    public function test_smtp_requires_starttls_for_mailjet(): void
    {
        $transport = Mail::mailer('smtp')->getSymfonyTransport();
        $this->assertInstanceOf(EsmtpTransport::class, $transport);
        $this->assertTrue($transport->isTlsRequired());
    }
}
