<?php

declare(strict_types=1);

namespace KaririCode\Notification\Tests\Support;

use KaririCode\Email\Address;
use KaririCode\Email\Email;
use KaririCode\Notification\Core\Channel\ToEmail;
use KaririCode\Notification\Core\Channel\ToWebhook;
use KaririCode\Notification\Notification;
use KaririCode\Notification\Recipient;
use KaririCode\Webhook\WebhookMessage;
use Override;

/** A notification whose content breaks a rule of each channel's package. */
final readonly class BrokenContent implements Notification, ToEmail, ToWebhook
{
    #[Override]
    public function type(): string
    {
        return 'broken.content';
    }

    #[Override]
    public function channels(Recipient $recipient): array
    {
        return ['email', 'webhook'];
    }

    #[Override]
    public function toEmail(Recipient $recipient, Address $to): Email
    {
        return new Email(new Address('billing@example.com'), "Two\r\nlines");
    }

    #[Override]
    public function toWebhook(Recipient $recipient): WebhookMessage
    {
        return WebhookMessage::create('broken content', [], new \DateTimeImmutable());
    }
}
