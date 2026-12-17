<?php

declare(strict_types=1);

namespace KaririCode\Notification\Tests\Support;

use DateTimeImmutable;
use KaririCode\Email\Address;
use KaririCode\Email\Email;
use KaririCode\Notification\Core\Channel\ToEmail;
use KaririCode\Notification\Core\Channel\ToWebhook;
use KaririCode\Notification\Notification;
use KaririCode\Notification\Recipient;
use KaririCode\Webhook\WebhookMessage;
use Override;

/** A notification with content for email and webhooks, and the channels it is given. */
final readonly class InvoicePaid implements Notification, ToEmail, ToWebhook
{
    /** @param list<string> $channels */
    public function __construct(public string $number = '1042', private array $channels = ['email', 'webhook'], private string $type = 'invoice.paid') {}

    #[Override]
    public function type(): string
    {
        return $this->type;
    }

    #[Override]
    public function channels(Recipient $recipient): array
    {
        return $this->channels;
    }

    #[Override]
    public function toEmail(Recipient $recipient, Address $to): Email
    {
        return new Email(new Address('billing@example.com', 'Example Billing'), "Invoice {$this->number} is paid")
            ->withTo($to)
            ->withText("Thank you. Invoice {$this->number} is paid.");
    }

    #[Override]
    public function toWebhook(Recipient $recipient): WebhookMessage
    {
        return WebhookMessage::create('invoice.paid', ['invoice' => $this->number, 'customer' => $recipient->id], new DateTimeImmutable('2026-12-16 12:00:00 UTC'), 'evt_' . $this->number);
    }
}
