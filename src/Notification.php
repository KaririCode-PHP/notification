<?php

declare(strict_types=1);

namespace KaririCode\Notification;

/**
 * Something the application tells a person or a system, once, on whatever
 * channels fit: an invoice paid, a password changed, a deal won. A
 * notification names its type, which preferences and logs use, and the
 * channels to try for a recipient, in order of preference; the content for
 * each channel comes from the interface of that channel it implements, such
 * as ToEmail or ToWebhook, so a channel sends only what was written for it.
 *
 * Preconditions: type() returns 1 to 128 characters of dot-separated
 * segments of letters, digits, underscores and hyphens; channels() returns a
 * list of distinct channel names the notifier has.
 *
 * Thread-safety: an implementation states its own; a notification is
 * usually an immutable value built for one event.
 *
 * Side effects: none expected; channels() may read the recipient.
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
 *         return ['email', 'webhook'];
 *     }
 * };
 *
 * $email = new InMemoryChannel('email');
 * $webhook = new InMemoryChannel('webhook');
 * $result = new Notifier([$webhook, $email])->notify(Recipient::of('user:42'), $invoicePaid);
 *
 * // the notification's order, not the notifier's
 * assert($result->channels[0]->channel === 'email' && $result->channels[1]->channel === 'webhook');
 * ```
 *
 * References: ADR-001; ADR-002.
 *
 * @see https://github.com/KaririCode-PHP/notification/blob/main/docs/adr/ADR-001-notifications-recipients-and-routes.md
 *
 * @api
 */
interface Notification
{
    /** A stable name of the kind of notification, such as invoice.paid. */
    public function type(): string;

    /**
     * The channels to try for the recipient, in order of preference.
     *
     * @return list<string>
     */
    public function channels(Recipient $recipient): array;
}
