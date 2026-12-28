<?php

declare(strict_types=1);

namespace KaririCode\Notification\Exception;

use KaririCode\Exception\ConfigurationException;

// ── Exception: DuplicateChannelException ─────────────────────────────
// Two channels of a notifier with one name (code 4221).
// ─────────────────────────────────────────────────────────────────────

/**
 * Two channels given to a notifier share a name, so a notification's list
 * could not pick one.
 *
 * One final class per failure (KaririCode Specification 4.8.1 §8.4,
 * ADR-006): a kariricode/contract Configuration failure, code NT_4221
 * (NotificationCode::DuplicateChannel). Its private constructor fixes the
 * code; each named constructor states one rule. It implements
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
 * use KaririCode\Notification\Core\Channel\InMemoryChannel;
 * use KaririCode\Notification\Exception\DuplicateChannelException;
 * use KaririCode\Notification\Notifier;
 *
 * $channels = [new InMemoryChannel('email'), new InMemoryChannel('email')];
 *
 * try {
 *     new Notifier($channels);
 * } catch (DuplicateChannelException $e) {
 *     $refused = $e;
 * }
 *
 * assert(isset($refused));
 * assert($refused->channel === 'email');
 * ```
 *
 * References: ADR-002; KaririCode Specification 4.8.1 §8.4; ADR-005,
 * ADR-006.
 *
 * @see https://github.com/KaririCode-PHP/exception
 *
 * @api
 */
final class DuplicateChannelException extends ConfigurationException implements NotificationConfigurationException
{
    /** The channel name, as the code that broke the rule wrote it. */
    public private(set) string $channel = '';

    private function __construct(string $message)
    {
        parent::__construct(errorCode: NotificationCode::DuplicateChannel, message: $message);
    }

    public static function named(string $channel): self
    {
        $failure = new self('Two channels are named ' . self::quote($channel) . '; a name picks one channel.');
        $failure->channel = $channel;

        return $failure;
    }
}
