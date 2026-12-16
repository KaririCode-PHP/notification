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
 *     try {
 *         $notifier->notify($recipient, $notification);
 *     } catch (NotificationException $e) {
 *         $logger->error($e->getMessage());   // "[NT_4222] The notification asks for channel \"sms\" ..."
 *     }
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
