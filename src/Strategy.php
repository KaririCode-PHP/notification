<?php

declare(strict_types=1);

namespace KaririCode\Notification;

/**
 * How many of the channels a notification asks for are used:
 *
 *     All           every channel, as for an invoice the customer should
 *                   get by email and their system by webhook
 *     FirstSuccess  the channels in order, stopping at the first that
 *                   sends, as for a code that must arrive once, by one way
 *
 * Preconditions: none.
 *
 * Thread-safety: an enum case is immutable.
 *
 * Side effects: none.
 *
 * Example:
 *
 *     $notifier->notify($recipient, $loginCode, Strategy::FirstSuccess);
 *
 * References: ADR-002.
 *
 * @see https://github.com/KaririCode-PHP/notification/blob/main/docs/adr/ADR-002-the-notifier.md
 *
 * @api
 */
enum Strategy: string
{
    case All = 'all';
    case FirstSuccess = 'first_success';
}
