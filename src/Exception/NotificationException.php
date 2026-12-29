<?php

declare(strict_types=1);

namespace KaririCode\Notification\Exception;

use KaririCode\Exception\ErrorCode;
use Throwable;

/**
 * Marks every exception kariricode/notification throws, so a caller can
 * catch the package's failures in one clause and read their code. These are
 * mistakes in a notification, a recipient or a notifier, found before
 * anything is sent; a failed delivery is not an exception but a channel
 * result (ADR-003).
 *
 * Preconditions: implemented only by this package's exceptions; each
 * carries a NotificationCode.
 *
 * Thread-safety: an exception belongs to the call that threw it.
 *
 * Side effects: none.
 *
 * Example:
 *
 * ```php
 * use KaririCode\Notification\Core\Channel\InMemoryChannel;
 * use KaririCode\Notification\Exception\NotificationCode;
 * use KaririCode\Notification\Exception\NotificationException;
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
 * $notifier = new Notifier([new InMemoryChannel('email')]);
 * $ana = Recipient::of('user:42');
 *
 * try {
 *     $notifier->notify($ana, $invoicePaid);
 * } catch (NotificationException $e) {
 *     $refused = $e;
 * }
 *
 * assert(isset($refused));
 * assert($refused->errorCode === NotificationCode::UnknownChannel);
 * assert(str_contains($refused->getMessage(), 'NT_4222'));
 * ```
 *
 * References: kariricode/exception ErrorCode; ADR-005.
 *
 * @see https://github.com/KaririCode-PHP/exception
 *
 * @api
 */
interface NotificationException extends Throwable
{
    public ErrorCode $errorCode { get; }
}
