<?php

declare(strict_types=1);

namespace KaririCode\Notification\Core\Channel;

use KaririCode\Notification\Core\Result\ChannelResult;
use KaririCode\Notification\Exception\InvalidNotificationException;
use KaririCode\Notification\Notification;
use KaririCode\Notification\Recipient;
use Override;

/**
 * A channel that keeps what it is given and sends nothing, so a test sees
 * which notifications went to whom; every send is Sent. It needs no route
 * and no content interface.
 *
 * Preconditions: the name follows the channel rule.
 *
 * Thread-safety: none; one instance per test.
 *
 * Side effects: appends to $sent.
 *
 * Example:
 *
 *     $email = new InMemoryChannel('email');
 *     new Notifier([$email])->notify($ana, $invoicePaid);
 *     $email->sent[0]['notification'];   // $invoicePaid
 *
 * References: ADR-003.
 *
 * @see https://github.com/KaririCode-PHP/notification/blob/main/docs/adr/ADR-003-results-not-exceptions.md
 *
 * @api
 */
final class InMemoryChannel implements Channel
{
    /** @var list<array{notification: Notification, recipient: Recipient}> */
    public private(set) array $sent = [];

    /** @throws InvalidNotificationException when the name breaks the channel rule */
    public function __construct(private readonly string $name)
    {
        if (preg_match(Recipient::CHANNEL_NAME, $name) !== 1) {
            throw InvalidNotificationException::invalidChannelName();
        }
    }

    #[Override]
    public function name(): string
    {
        return $this->name;
    }

    #[Override]
    public function send(Notification $notification, Recipient $recipient): ChannelResult
    {
        $this->sent[] = ['notification' => $notification, 'recipient' => $recipient];

        return ChannelResult::sent($this->name);
    }
}
