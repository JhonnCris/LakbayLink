<?php

namespace App\Mail;

use App\Domains\Administration\AuditLogger;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Symfony\Component\Mailer\Exception\TransportException;
use Symfony\Component\Mailer\SentMessage;
use Symfony\Component\Mailer\Transport\AbstractTransport;
use Symfony\Component\Mime\Email;

final class MailjetTransport extends AbstractTransport
{
    public function __construct(private string $username, private string $password)
    {
        parent::__construct();
    }

    public function __toString(): string
    {
        return 'mailjet';
    }

    protected function doSend(SentMessage $message): void
    {
        $status = 'failed';
        try {
            $this->submit($message);
            $status = 'accepted';
        } finally {
            try {
                app(AuditLogger::class)->operation('mailjet', $status);
            } catch (\Throwable) {
                // A monitoring failure must never cause a duplicate email.
                logger()->warning('Mailjet status could not be recorded.');
            }
        }
    }

    private function submit(SentMessage $message): void
    {
        $email = $message->getOriginalMessage();
        $recipients = $message->getEnvelope()->getRecipients();
        if (! $email instanceof Email || count($email->getFrom()) !== 1 || count($recipients) !== 1
            || $email->getAttachments() || $email->getCc() || $email->getBcc() || $email->getReplyTo()) {
            throw new TransportException('Expected a single-recipient account notification.');
        }
        if ($this->username === '' || $this->password === '') {
            throw new TransportException('Missing Mailjet credentials.');
        }

        $from = $email->getFrom()[0];
        $payload = array_filter([
            'From' => ['Email' => $from->getAddress(), 'Name' => $from->getName()],
            'To' => [['Email' => $recipients[0]->getAddress()]],
            'Subject' => $email->getSubject(),
            'TextPart' => $email->getTextBody(),
            'HTMLPart' => $email->getHtmlBody(),
            'TrackClicks' => 'disabled',
            'TrackOpens' => 'disabled',
        ], fn ($value) => $value !== null);

        try {
            $response = Http::withBasicAuth($this->username, $this->password)
                ->withoutRedirecting()->connectTimeout(5)->timeout(15)
                ->post('https://api.mailjet.com/v3.1/send', ['Messages' => [$payload]]);
        } catch (ConnectionException) {
            throw new TransportException('Mailjet connection failed.');
        }

        if (! $response->successful() || $response->json('Messages.0.Status') !== 'success') {
            throw new TransportException('Mailjet did not confirm submission.');
        }
    }
}
