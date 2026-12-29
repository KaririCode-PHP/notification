<?php

declare(strict_types=1);

namespace KaririCode\Notification\Exception;

use KaririCode\Exception\ConfigurationException;

// ── Exception: InvalidNotificationTypeException ──────────────────────
// A notification's type that breaks its rule (code 4202).
// ─────────────────────────────────────────────────────────────────────

/**
 * A notification's type that is not 1 to 128 characters of dot-separated
 * segments of letters, digits, underscores and hyphens. The notification
 * class fixes it, so the family is Configuration (E-076).
 *
 * One final class per failure (KaririCode Specification 4.8.1 §8.4,
 * ADR-006): a kariricode/contract Configuration failure, code NT_4202
 * (NotificationCode::InvalidType). Its private constructor fixes the code;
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
 * use KaririCode\Notification\Core\Channel\InMemoryChannel;
 * use KaririCode\Notification\Exception\InvalidNotificationTypeException;
 * use KaririCode\Notification\Notification;
 * use KaririCode\Notification\Notifier;
 * use KaririCode\Notification\Recipient;
 *
 * $invoicePaid = new class implements Notification {
 *     public function type(): string
 *     {
 *         return 'invoice paid';
 *     }
 *
 *     public function channels(Recipient $recipient): array
 *     {
 *         return ['email'];
 *     }
 * };
 * $notifier = new Notifier([new InMemoryChannel('email')]);
 * $ana = Recipient::of('user:42');
 *
 * try {
 *     $notifier->notify($ana, $invoicePaid);
 * } catch (InvalidNotificationTypeException $e) {
 *     $refused = $e;
 * }
 *
 * assert(isset($refused));
 * assert($refused->type === 'invoice paid');
 * ```
 *
 * References: ADR-001; KaririCode Specification 4.8.1 §8.4; ADR-005,
 * ADR-006.
 *
 * @see https://github.com/KaririCode-PHP/exception
 *
 * @api
 */
final class InvalidNotificationTypeException extends ConfigurationException implements InvalidNotificationException
{
    /** The notification's type, as its class returned it. */
    public private(set) string $type = '';

    private function __construct(string $message)
    {
        parent::__construct(errorCode: NotificationCode::InvalidType, message: $message);
    }

    public static function malformed(string $type): self
    {
        $failure = new self('The notification type ' . self::quote($type) . ' breaks the rule: 1 to 128 characters of dot-separated segments of letters, digits, underscores and hyphens, such as invoice.paid.');
        $failure->type = $type;

        return $failure;
    }
}
