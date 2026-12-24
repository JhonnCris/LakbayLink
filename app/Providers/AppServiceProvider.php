<?php

namespace App\Providers;

use App\Domains\Administration\VisitorAnalyticsService;
use App\Mail\MailjetTransport;
use Illuminate\Notifications\Events\NotificationFailed;
use Illuminate\Notifications\Events\NotificationSent;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        Mail::extend('mailjet', fn (array $config) => new MailjetTransport(
            (string) $config['username'], (string) $config['password']
        ));

        Event::listen([NotificationSent::class, NotificationFailed::class], function ($event) {
            $mailer = config('mail.default');
            if ($event->channel !== 'mail' || ! ($mailer === 'mailjet'
                || ($mailer === 'smtp' && config('mail.mailers.smtp.host') === 'in-v3.mailjet.com'))) {
                return;
            }

            // A telemetry error must never cause a duplicate submission.
            rescue(fn () => app(VisitorAnalyticsService::class)->recordEvent(
                $event instanceof NotificationSent ? 'email_sent' : 'email_failed'
            ));
        });
    }
}
