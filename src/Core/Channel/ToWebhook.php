<?php

declare(strict_types=1);

namespace KaririCode\Notification\Core\Channel;

use KaririCode\Notification\Recipient;
use KaririCode\Webhook\Exception\WebhookException;
use KaririCode\Webhook\WebhookMessage;

/**
 * The webhook content of a notification: implemented by a notification that
 * can go to a recipient's system, which builds the Standard Webhooks message.
 * WebhookChannel skips a notification that does not implement it.
 *
 * Preconditions: none; an id that stays the same when the notification is
 * sent again lets the receiver drop the copy.
 *
 * Thread-safety: an implementation states its own.
 *
 * Side effects: create() of kariricode/webhook reads random bytes when no id
 * is given.
 *
 * Example:
 *
 * ```php
 * use KaririCode\Notification\Core\Channel\ToWebhook;
 * use KaririCode\Notification\Notification;
 * use KaririCode\Notification\Recipient;
 * use KaririCode\Webhook\WebhookMessage;
 *
 * final class InvoicePaid implements Notification, ToWebhook
 * {
 *     public function type(): string
 *     {
 *         return 'invoice.paid';
 *     }
 *
 *     public function channels(Recipient $recipient): array
 *     {
 *         return ['webhook'];
 *     }
 *
 *     public function toWebhook(Recipient $recipient): WebhookMessage
 *     {
 *         $paidAt = new DateTimeImmutable('2026-03-01T12:00:00Z');
 *
 *         return WebhookMessage::create('invoice.paid', ['invoice' => 1042], $paidAt, 'evt_1042');
 *     }
 * }
 *
 * $message = new InvoicePaid()->toWebhook(Recipient::of('account:7'));
 *
 * assert($message->id === 'evt_1042');
 * assert($message->data === ['invoice' => 1042]);
 * ```
 *
 * References: kariricode/webhook; ADR-001.
 *
 * @see https://github.com/KaririCode-PHP/webhook
 *
 * @api
 */
interface ToWebhook
{
    /** @throws WebhookException when the message breaks a rule of the webhook package */
    public function toWebhook(Recipient $recipient): WebhookMessage;
}
