<?php

declare(strict_types=1);

namespace KaririCode\Notification\Exception;

use KaririCode\Exception\ConfigurationException;

// ── Exception: UnknownChannelException ───────────────────────────────
// A channel the notifier does not have (code 4222).
// ─────────────────────────────────────────────────────────────────────

/**
 * A notification asks for a channel by a name that none of the notifier's
 * channels has.
 *
 * One final class per failure (KaririCode Specification 4.8.1 §8.4,
 * ADR-006): a kariricode/contract Configuration failure, code NT_4222
 * (NotificationCode::UnknownChannel). Its private constructor fixes the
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
 * use KaririCode\Notification\Exception\UnknownChannelException;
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
 *         return ['fax'];
 *     }
 * };
 * $notifier = new Notifier([new InMemoryChannel('email')]);
 * $ana = Recipient::of('user:42');
 *
 * try {
 *     $notifier->notify($ana, $invoicePaid);
 * } catch (UnknownChannelException $e) {
 *     $refused = $e;
 * }
 *
 * assert(isset($refused));
 * assert($refused->channel === 'fax');
 * ```
 *
 * References: ADR-002; KaririCode Specification 4.8.1 §8.4; ADR-005,
 * ADR-006.
 *
 * @see https://github.com/KaririCode-PHP/exception
 *
 * @api
 */
final class UnknownChannelException extends ConfigurationException implements NotificationConfigurationException
{
    /** The channel name, as the code that broke the rule wrote it. */
    public private(set) string $channel = '';

    private function __construct(string $message)
    {
        parent::__construct(errorCode: NotificationCode::UnknownChannel, message: $message);
    }

    public static function named(string $channel): self
    {
        $failure = new self('The notification asks for channel ' . self::quote($channel) . ', which the notifier does not have.');
        $failure->channel = $channel;

        return $failure;
    }
}
