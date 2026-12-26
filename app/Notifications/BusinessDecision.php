<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class BusinessDecision extends Notification
{
    public function __construct(public readonly string $status) {}

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $message = match ($this->status) {
            'approved' => 'Your business submission was approved.',
            'rejected' => 'Your business submission was declined.',
            'changes_requested' => 'Please revise your business submission.',
            default => throw new \InvalidArgumentException('Unsupported business review decision.'),
        };

        return (new MailMessage)
            ->subject('LakbayLink business review')
            ->line($message)
            ->line('Sign in to see the review and any feedback.')
            ->action('View business dashboard', route('business.index'));
    }
}
