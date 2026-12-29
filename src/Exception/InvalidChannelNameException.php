<?php

declare(strict_types=1);

namespace KaririCode\Notification\Exception;

use KaririCode\Exception\ConfigurationException;

// ── Exception: InvalidChannelNameException ───────────────────────────
// A channel name that breaks its rule (code 4201).
// ─────────────────────────────────────────────────────────────────────

/**
 * A channel's name, or the name of a recipient's route, that breaks the
 * rule of a channel name: a lowercase letter, then up to 31 lowercase
 * letters, digits, underscores and hyphens. The code that names the
 * channel fixes it, so the family is Configuration (E-076).
 *
 * One final class per failure (KaririCode Specification 4.8.1 §8.4,
 * ADR-006): a kariricode/contract Configuration failure, code NT_4201
 * (NotificationCode::InvalidChannelName). Its private constructor fixes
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
 * use KaririCode\Notification\Core\Channel\InMemoryChannel;
 * use KaririCode\Notification\Exception\InvalidChannelNameException;
 *
 * try {
 *     new InMemoryChannel('E-mail');
 * } catch (InvalidChannelNameException $e) {
 *     $refused = $e;
 * }
 *
 * assert(isset($refused));
 * assert($refused->channel === 'E-mail');
 * ```
 *
 * References: ADR-001; ADR-002; KaririCode Specification 4.8.1 §8.4;
 * ADR-005, ADR-006.
 *
 * @see https://github.com/KaririCode-PHP/exception
 *
 * @api
 */
final class InvalidChannelNameException extends ConfigurationException implements InvalidNotificationException
{
    /** The channel name, as the code that broke the rule wrote it. */
    public private(set) string $channel = '';

    private function __construct(string $message)
    {
        parent::__construct(errorCode: NotificationCode::InvalidChannelName, message: $message);
    }

    public static function malformed(string $channel): self
    {
        $failure = new self('The channel name ' . self::quote($channel) . ' breaks the rule: a lowercase letter, then up to 31 lowercase letters, digits, underscores and hyphens.');
        $failure->channel = $channel;

        return $failure;
    }
}
