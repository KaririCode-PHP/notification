<?php

declare(strict_types=1);

namespace KaririCode\Notification;

/**
 * Whether a recipient wants a kind of notification on a channel: the
 * application's record of opt-outs, such as "no marketing by email". The
 * notifier asks before each channel, and skips the channels the answer
 * refuses.
 *
 * Preconditions: none; an implementation decides, for instance, that a
 * security alert ignores opt-outs.
 *
 * Thread-safety: an implementation states its own.
 *
 * Side effects: an implementation may read a store.
 *
 * Example:
 *
 * ```php
 * use KaririCode\Notification\Core\Channel\InMemoryChannel;
 * use KaririCode\Notification\Core\Result\SkipReason;
 * use KaririCode\Notification\Notification;
 * use KaririCode\Notification\Notifier;
 * use KaririCode\Notification\Preferences;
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
 * $optedOut = new class implements Preferences {
 *     public function allows(Recipient $recipient, Notification $notification, string $channel): bool
 *     {
 *         return $channel !== 'email';
 *     }
 * };
 * $notifier = new Notifier([new InMemoryChannel('email')], $optedOut);
 * $result = $notifier->notify(Recipient::of('user:42'), $invoicePaid);
 *
 * assert($result->channels[0]->skipReason === SkipReason::OptedOut);
 * ```
 *
 * References: ADR-002.
 *
 * @see https://github.com/KaririCode-PHP/notification/blob/main/docs/adr/ADR-002-the-notifier.md
 *
 * @api
 */
interface Preferences
{
    public function allows(Recipient $recipient, Notification $notification, string $channel): bool;
}
