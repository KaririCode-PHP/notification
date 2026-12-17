<?php

declare(strict_types=1);

namespace KaririCode\Notification\Tests\Support;

use KaririCode\Email\Core\Transport\Transport;
use KaririCode\Email\Email;
use KaririCode\Email\Exception\MailException;
use KaririCode\Email\SentMessage;
use Override;

/** An email transport whose every send fails with the given exception. */
final readonly class FailingTransport implements Transport
{
    public function __construct(private MailException $failure) {}

    #[Override]
    public function send(Email $email): SentMessage
    {
        throw $this->failure;
    }
}
