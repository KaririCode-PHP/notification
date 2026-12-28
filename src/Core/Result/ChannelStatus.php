<?php

declare(strict_types=1);

namespace KaririCode\Notification\Core\Result;

/**
 * What became of a notification on one channel:
 *
 *     Sent     the channel handed it on: the mail server took the message,
 *              the endpoint answered 2xx
 *     Skipped  the channel was not tried, for the SkipReason given
 *     Failed   the channel tried and did not send; the failure says why, and
 *              whether another attempt can help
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
 * use KaririCode\Notification\Notification;
 * use KaririCode\Notification\Notifier;
 * use KaririCode\Notification\Recipient;
 *
 * $invoicePaid = new class implements Notification {
 *     public function type(): string
 *     {
 *         return 'invoice.paid';
 *     }
 *
 *     public function channels(Recipient $recipient): array
 *     {
 *         return ['email'];
 *     }
 * };
 *
 * $notifier = new Notifier([new InMemoryChannel('email')]);
 * $result = $notifier->notify(Recipient::of('user:42'), $invoicePaid);
 * $line = $result->channels[0]->channel . ': ' . $result->channels[0]->status->value;
 *
 * assert($line === 'email: sent');
 * ```
 *
 * References: ADR-003.
 *
 * @see https://github.com/KaririCode-PHP/notification/blob/main/docs/adr/ADR-003-results-not-exceptions.md
 *
 * @api
 */
enum ChannelStatus: string
{
    case Sent = 'sent';
    case Skipped = 'skipped';
    case Failed = 'failed';
}
