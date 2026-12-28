<?php

declare(strict_types=1);

namespace KaririCode\Notification\Exception;

use KaririCode\Exception\ConfigurationException;

// ── Exception: NoChannelsException ───────────────────────────────────
// A notifier built without a channel (code 4220).
// ─────────────────────────────────────────────────────────────────────

/**
 * A notifier built with no channel, which could deliver nothing.
 *
 * One final class per failure (KaririCode Specification 4.8.1 §8.4,
 * ADR-006): a kariricode/contract Configuration failure, code NT_4220
 * (NotificationCode::NoChannels). Its private constructor fixes the code;
 * each named constructor states one rule. It implements
 * NotificationConfigurationException, so a catch of that name takes it
 * with the other failures of its block.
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
 * use KaririCode\Notification\Exception\NoChannelsException;
 * use KaririCode\Notification\Exception\NotificationCode;
 * use KaririCode\Notification\Notifier;
 *
 * try {
 *     new Notifier([]);
 * } catch (NoChannelsException $e) {
 *     $refused = $e;
 * }
 *
 * assert(isset($refused));
 * assert($refused->errorCode === NotificationCode::NoChannels);
 * ```
 *
 * References: ADR-002; KaririCode Specification 4.8.1 §8.4; ADR-005,
 * ADR-006.
 *
 * @see https://github.com/KaririCode-PHP/exception
 *
 * @api
 */
final class NoChannelsException extends ConfigurationException implements NotificationConfigurationException
{
    private function __construct(string $message)
    {
        parent::__construct(errorCode: NotificationCode::NoChannels, message: $message);
    }

    public static function forNotifier(): self
    {
        return new self('A notifier needs at least one channel.');
    }
}
