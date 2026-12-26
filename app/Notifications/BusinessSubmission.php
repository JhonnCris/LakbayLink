<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class BusinessSubmission extends Notification
{
    public function __construct(public readonly bool $review = false) {}

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject($this->review ? 'LakbayLink business application awaiting review' : 'LakbayLink business submission received')
            ->line($this->review ? 'A business submission is ready for administrative review.' : 'We received your business submission. You can check its status in your dashboard.')
            ->action($this->review ? 'Review submissions' : 'View business dashboard', route($this->review ? 'admin.business' : 'business.index'));
    }
}
