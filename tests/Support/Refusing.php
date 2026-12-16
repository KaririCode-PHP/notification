<?php

declare(strict_types=1);

namespace KaririCode\Notification\Tests\Support;

use KaririCode\Notification\Notification;
use KaririCode\Notification\Preferences;
use KaririCode\Notification\Recipient;
use Override;

/** Preferences that refuse the channels given, and record what they were asked. */
final class Refusing implements Preferences
{
    /** @var list<string> */
    public array $asked = [];

    /** @var list<string> */
    private readonly array $channels;

    public function __construct(string ...$channels)
    {
        $this->channels = array_values($channels);
    }

    #[Override]
    public function allows(Recipient $recipient, Notification $notification, string $channel): bool
    {
        $this->asked[] = $recipient->id . ' ' . $notification->type() . ' ' . $channel;

        return !in_array($channel, $this->channels, true);
    }
}
