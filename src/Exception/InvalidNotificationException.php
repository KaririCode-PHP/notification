<?php

declare(strict_types=1);

namespace KaririCode\Notification\Exception;

use KaririCode\Exception\ValidationException;

/**
 * A notification or a recipient that breaks a rule: the recipient's id, a
 * channel name, the notification's type or the list of channels it asks for
 * has the wrong form. Thrown before any channel is tried, so nothing was
 * sent and a corrected value succeeds.
 *
 *     4200–4203  the recipient's id, a channel name, the type, the list
 *
 * Preconditions: built only through the named constructors. Messages state
 * the rule, never the rejected value: a recipient's id may be personal data
 * (Specification E-047).
 *
 * Thread-safety: an exception belongs to the call that threw it.
 *
 * Side effects: none.
 *
 * Example:
 *
 *     Recipient::of('');
 *     // [NT_4200] A recipient id must be 1 to 256 bytes of UTF-8 without control characters.
 *
 * References: kariricode/exception ValidationException; ADR-001; ADR-005.
 *
 * @see https://github.com/KaririCode-PHP/exception
 *
 * @api
 */
final class InvalidNotificationException extends ValidationException implements NotificationException
{
    private function __construct(NotificationCode $code, string $message)
    {
        parent::__construct(errorCode: $code, message: $message);
    }

    public static function invalidRecipientId(): self
    {
        return new self(NotificationCode::InvalidRecipientId, 'A recipient id must be 1 to 256 bytes of UTF-8 without control characters.');
    }

    public static function invalidChannelName(): self
    {
        return new self(NotificationCode::InvalidChannelName, 'A channel name must be 1 to 32 characters: a lowercase letter, then lowercase letters, digits, underscores and hyphens.');
    }

    public static function invalidType(): self
    {
        return new self(NotificationCode::InvalidType, 'A notification type must be 1 to 128 characters of dot-separated segments of letters, digits, underscores and hyphens, such as invoice.paid.');
    }

    public static function invalidChannelList(string $rule): self
    {
        return new self(NotificationCode::InvalidChannelList, "The channels a notification asks for must be a list of channel names: {$rule}.");
    }
}
