<?php

declare(strict_types=1);

namespace KaririCode\Notification\Exception;

use KaririCode\Exception\ConfigurationException;

// ── Exception: InvalidChannelListException ───────────────────────────
// A list of channels a notification asks for that breaks a rule (code 4203).
// ─────────────────────────────────────────────────────────────────────

/**
 * The list of channels a notification asks for holds something that is not
 * a channel name, or one name twice. The notification class fixes it, so
 * the family is Configuration (E-076).
 *
 * One final class per failure (KaririCode Specification 4.8.1 §8.4,
 * ADR-006): a kariricode/contract Configuration failure, code NT_4203
 * (NotificationCode::InvalidChannelList). Its private constructor fixes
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
 * use KaririCode\Notification\Exception\InvalidChannelListException;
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
 *         return ['email', 'email'];
 *     }
 * };
 * $notifier = new Notifier([new InMemoryChannel('email')]);
 * $ana = Recipient::of('user:42');
 *
 * try {
 *     $notifier->notify($ana, $invoicePaid);
 * } catch (InvalidChannelListException $e) {
 *     $refused = $e;
 * }
 *
 * assert(isset($refused));
 * assert($refused->channel === 'email');
 * ```
 *
 * References: ADR-001; ADR-002; KaririCode Specification 4.8.1 §8.4;
 * ADR-005, ADR-006.
 *
 * @see https://github.com/KaririCode-PHP/exception
 *
 * @api
 */
final class InvalidChannelListException extends ConfigurationException implements InvalidNotificationException
{
    /** The channel name, as the code that broke the rule wrote it. */
    public private(set) string $channel = '';

    private function __construct(string $message)
    {
        parent::__construct(errorCode: NotificationCode::InvalidChannelList, message: $message);
    }

    public static function notAChannelName(string $channel): self
    {
        $failure = new self('The notification asks for ' . self::quote($channel) . ', which is not a channel name: a lowercase letter, then up to 31 lowercase letters, digits, underscores and hyphens.');
        $failure->channel = $channel;

        return $failure;
    }

    public static function channelTwice(string $channel): self
    {
        $failure = new self('The notification asks for channel ' . self::quote($channel) . ' twice; a channel may appear once.');
        $failure->channel = $channel;

        return $failure;
    }
}
