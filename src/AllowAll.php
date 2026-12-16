<?php

declare(strict_types=1);

namespace KaririCode\Notification;

use Override;

/**
 * The preferences of an application that keeps none: every recipient
 * accepts every notification on every channel. The notifier's default.
 *
 * Preconditions: none.
 *
 * Thread-safety: stateless.
 *
 * Side effects: none.
 *
 * Example:
 *
 *     new AllowAll()->allows($recipient, $notification, 'email');   // true
 *
 * References: ADR-002.
 *
 * @see https://github.com/KaririCode-PHP/notification/blob/main/docs/adr/ADR-002-the-notifier.md
 *
 * @api
 */
final readonly class AllowAll implements Preferences
{
    #[Override]
    public function allows(Recipient $recipient, Notification $notification, string $channel): bool
    {
        return true;
    }
}
