<?php

declare(strict_types=1);

namespace KaririCode\Notification\Tests\Support;

use KaririCode\Notification\Notification;
use KaririCode\Notification\Recipient;
use Override;

/** A notification without content for any channel, with the type and the channels it is given. */
final readonly class PlainNotice implements Notification
{
    /** @param list<string> $channels */
    public function __construct(private array $channels, private string $type = 'system.notice') {}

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
}
