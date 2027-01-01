<?php

declare(strict_types=1);

namespace KaririCode\Notification\Exception;

use KaririCode\Exception\ConfigurationException;

// ── Exception: InvalidRetryException ─────────────────────────────────
// A retry that breaks a rule (code 4204).
// ─────────────────────────────────────────────────────────────────────

/**
 * A retry whose attempt is below 1. NotificationResult::retry() counts from
 * the attempt before, so only a retry that the application builds itself can
 * break the rule.
 *
 * One final class per failure (KaririCode Specification 4.8.1 §8.4,
 * ADR-006): a kariricode/contract Configuration failure, code NT_4204
 * (NotificationCode::InvalidRetry). Its private constructor fixes the code;
 * each named constructor states one rule. It implements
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
 * use KaririCode\Notification\Core\Result\Retry;
 * use KaririCode\Notification\Exception\InvalidRetryException;
 * use KaririCode\Notification\Exception\NotificationCode;
 *
 * try {
 *     new Retry(['email'], attempt: 0);
 * } catch (InvalidRetryException $e) {
 *     $refused = $e;
 * }
 *
 * assert(isset($refused));
 * assert($refused->errorCode === NotificationCode::InvalidRetry);
 * ```
 *
 * References: ADR-003; KaririCode Specification 4.8.1 §8.4; ADR-005,
 * ADR-006.
 *
 * @see https://github.com/KaririCode-PHP/exception
 *
 * @api
 */
final class InvalidRetryException extends ConfigurationException implements InvalidNotificationException
{
    private function __construct(string $message)
    {
        parent::__construct(errorCode: NotificationCode::InvalidRetry, message: $message);
    }

    public static function attemptBelowOne(): self
    {
        return new self('The attempts of a retry are counted from 1.');
    }
}
