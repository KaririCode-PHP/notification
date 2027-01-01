<?php

declare(strict_types=1);

namespace KaririCode\Notification;

use KaririCode\Notification\Core\Result\ChannelResult;
use KaririCode\Notification\Core\Result\ChannelStatus;

/**
 * How many of the channels a notification asks for are used:
 *
 *     All           every channel, as for an invoice the customer should
 *                   get by email and their system by webhook
 *     FirstSuccess  the channels in order, stopping at the first that
 *                   sends, as for a code that needs one way to arrive; a
 *                   server that took the message without confirming it
 *                   counts as a failure, so a copy can go by the next
 *     AtMostOne     the channels in order, stopping at the first that
 *                   sends or may have sent, as for a notice where a second
 *                   copy is worse than none
 *
 * Preconditions: none.
 *
 * Thread-safety: an enum case is immutable.
 *
 * Side effects: none.
 *
 * Example:
 *
 * ```php
 * use KaririCode\Notification\Core\Channel\InMemoryChannel;
 * use KaririCode\Notification\Core\Result\SkipReason;
 * use KaririCode\Notification\Notification;
 * use KaririCode\Notification\Notifier;
 * use KaririCode\Notification\Recipient;
 * use KaririCode\Notification\Strategy;
 *
 * $invoicePaid = new class implements Notification {
 *     public function type(): string
 *     {
 *         return 'invoice.paid';
 *     }
 *
 *     public function channels(Recipient $recipient): array
 *     {
 *         return ['email', 'webhook'];
 *     }
 * };
 *
 * $notifier = new Notifier([new InMemoryChannel('email'), new InMemoryChannel('webhook')]);
 * $result = $notifier->notify(Recipient::of('user:42'), $invoicePaid, Strategy::FirstSuccess);
 *
 * assert($result->channels[1]->skipReason === SkipReason::NotNeeded);
 * ```
 *
 * References: ADR-002.
 *
 * @see https://github.com/KaririCode-PHP/notification/blob/main/docs/adr/ADR-002-the-notifier.md
 *
 * @api
 */
enum Strategy: string
{
    case All = 'all';
    case FirstSuccess = 'first_success';
    case AtMostOne = 'at_most_one';

    /** Whether a channel with this result is the last one to be tried. */
    public function endsWith(ChannelResult $result): bool
    {
        return match ($this) {
            self::All => false,
            self::FirstSuccess => $result->status === ChannelStatus::Sent,
            self::AtMostOne => $result->status === ChannelStatus::Sent || $result->unconfirmed,
        };
    }
}
