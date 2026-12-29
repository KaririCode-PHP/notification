<?php

declare(strict_types=1);

namespace KaririCode\Notification\Exception;

use KaririCode\Exception\ValidationException;

// ── Exception: InvalidRecipientIdException ───────────────────────────
// A recipient's id that breaks its rule (code 4200).
// ─────────────────────────────────────────────────────────────────────

/**
 * A recipient's id that is empty, longer than 256 bytes, not UTF-8 or
 * holds a control character. The message states the rule, never the id,
 * which may be personal data (Specification E-047).
 *
 * One final class per failure (KaririCode Specification 4.8.1 §8.4,
 * ADR-006): a kariricode/contract Validation failure, code NT_4200
 * (NotificationCode::InvalidRecipientId). Its private constructor fixes
 * the code; each named constructor states one rule. It implements
 * InvalidNotificationException, so a catch of that name takes it with the
 * other failures of its block.
 *
 * Preconditions: built only by its named constructors; a message states
 * the rule and never repeats a value a client supplied (E-047).
 *
 * Thread-safety: an exception, created per failure.
 *
 * Side effects: none.
 *
 * Example:
 *
 * ```php
 * use KaririCode\Notification\Exception\InvalidRecipientIdException;
 * use KaririCode\Notification\Exception\NotificationCode;
 * use KaririCode\Notification\Recipient;
 *
 * try {
 *     Recipient::of('');
 * } catch (InvalidRecipientIdException $e) {
 *     $refused = $e;
 * }
 *
 * assert(isset($refused));
 * assert($refused->errorCode === NotificationCode::InvalidRecipientId);
 * ```
 *
 * References: ADR-001; KaririCode Specification 4.8.1 §8.4; ADR-005,
 * ADR-006.
 *
 * @see https://github.com/KaririCode-PHP/exception
 *
 * @api
 */
final class InvalidRecipientIdException extends ValidationException implements InvalidNotificationException
{
    private function __construct(string $message)
    {
        parent::__construct(errorCode: NotificationCode::InvalidRecipientId, message: $message);
    }

    public static function malformed(): self
    {
        return new self('A recipient id must be 1 to 256 bytes of UTF-8 without control characters.');
    }
}
