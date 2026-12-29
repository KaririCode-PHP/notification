<?php

declare(strict_types=1);

namespace KaririCode\Notification\Core\Channel;

use KaririCode\Notification\Core\Result\ChannelResult;
use KaririCode\Notification\Notification;
use KaririCode\Notification\Recipient;

/**
 * One way to reach a recipient: email, a webhook, or one of the
 * application's own, such as SMS through a provider. A channel has a name,
 * which notifications ask for and recipients key their routes by, and sends
 * a notification to a recipient: it skips one without content for it or a
 * recipient without a route, and reports a failed delivery as a result, not
 * an exception, saying whether another attempt can help.
 *
 * Preconditions: name() returns 1 to 32 characters, a lowercase letter,
 * then lowercase letters, digits, underscores and hyphens, and never
 * changes. send() throws only for a defect of its own, never because a
 * delivery failed.
 *
 * Thread-safety: an implementation states its own.
 *
 * Side effects: an implementation delivers, usually over the network.
 *
 * Example:
 *
 * ```php
 * use KaririCode\Notification\Core\Channel\Channel;
 * use KaririCode\Notification\Core\Result\ChannelResult;
 * use KaririCode\Notification\Core\Result\SkipReason;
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
 *         return ['sms'];
 *     }
 * };
 *
 * $sms = new class implements Channel {
 *     public function name(): string
 *     {
 *         return 'sms';
 *     }
 *
 *     public function send(Notification $notification, Recipient $recipient): ChannelResult
 *     {
 *         return $recipient->route('sms') === null
 *             ? ChannelResult::skipped('sms', SkipReason::NoRoute)
 *             : ChannelResult::sent('sms');
 *     }
 * };
 * $result = new Notifier([$sms])->notify(Recipient::of('user:42'), $invoicePaid);
 *
 * assert($result->channels[0]->skipReason === SkipReason::NoRoute);
 * ```
 *
 * References: ADR-002; ADR-003.
 *
 * @see https://github.com/KaririCode-PHP/notification/blob/main/docs/adr/ADR-003-results-not-exceptions.md
 *
 * @api
 */
interface Channel
{
    /** The name notifications ask for and recipients key their routes by, such as email. */
    public function name(): string;

    public function send(Notification $notification, Recipient $recipient): ChannelResult;
}
