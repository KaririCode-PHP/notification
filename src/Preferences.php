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
 *     final readonly class StoredPreferences implements Preferences
 *     {
 *         public function allows(Recipient $recipient, Notification $notification, string $channel): bool
 *         {
 *             return !$this->optOuts->has($recipient->id, $notification->type(), $channel);
 *         }
 *     }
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
