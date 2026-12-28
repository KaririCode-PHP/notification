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
 * ```php
 * use KaririCode\Notification\AllowAll;
 * use KaririCode\Notification\Notification;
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
 * $allowed = new AllowAll()->allows(Recipient::of('user:42'), $invoicePaid, 'email');
 *
 * assert($allowed);
 * ```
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
