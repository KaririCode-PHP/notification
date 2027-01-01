<?php

declare(strict_types=1);

namespace KaririCode\Notification\Core\Result;

/**
 * Why a channel was not tried:
 *
 *     NotSupported  the notification has no content for the channel: it
 *                   does not implement the channel's interface
 *     NoRoute       the recipient has no route the channel can read
 *     OptedOut      the preferences refuse this notification on this channel
 *     NotNeeded     with Strategy::FirstSuccess or AtMostOne, an earlier
 *                   channel sent
 *     MayDuplicate  with Strategy::AtMostOne, an earlier channel may have
 *                   sent: nobody confirmed it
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
 * use KaririCode\Notification\Core\Channel\WebhookChannel;
 * use KaririCode\Notification\Core\Result\SkipReason;
 * use KaririCode\Notification\Notification;
 * use KaririCode\Notification\Recipient;
 * use KaririCode\Webhook\Core\Delivery\Dispatcher;
 *
 * $invoicePaid = new class implements Notification {
 *     public function type(): string
 *     {
 *         return 'invoice.paid';
 *     }
 *
 *     public function channels(Recipient $recipient): array
 *     {
 *         return ['webhook'];
 *     }
 * };
 *
 * $channel = new WebhookChannel(new Dispatcher());
 * $result = $channel->send($invoicePaid, Recipient::of('user:42'));
 *
 * // the notification has no ToWebhook content, so nothing goes over the network
 * assert($result->skipReason === SkipReason::NotSupported);
 * ```
 *
 * References: ADR-002; ADR-003.
 *
 * @see https://github.com/KaririCode-PHP/notification/blob/main/docs/adr/ADR-003-results-not-exceptions.md
 *
 * @api
 */
enum SkipReason: string
{
    case NotSupported = 'not_supported';
    case NoRoute = 'no_route';
    case OptedOut = 'opted_out';
    case NotNeeded = 'not_needed';
    case MayDuplicate = 'may_duplicate';
}
