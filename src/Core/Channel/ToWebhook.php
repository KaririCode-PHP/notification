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
 *     public function toWebhook(Recipient $recipient): WebhookMessage
 *     {
 *         return WebhookMessage::create('invoice.paid', ['invoice' => $this->number], $this->paidAt, 'evt_' . $this->eventId);
 *     }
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
