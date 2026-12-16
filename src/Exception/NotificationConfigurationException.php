<?php

declare(strict_types=1);

namespace KaririCode\Notification\Exception;

use KaririCode\Exception\ConfigurationException;

/**
 * A notifier that cannot do what it is asked: it has no channel, two of its
 * channels share a name, or a notification asks for a channel it does not
 * have. The setup must change; nothing was sent.
 *
 *     4220–4222  no channel, a duplicate name, an unknown channel
 *
 * Preconditions: built only through the named constructors. A channel name,
 * which the code chooses, is quoted.
 *
 * Thread-safety: an exception belongs to the call that threw it.
 *
 * Side effects: none.
 *
 * Example:
 *
 *     new Notifier([new InMemoryChannel('email'), new InMemoryChannel('email')]);
 *     // [NT_4221] Two channels are named "email"; a name picks one channel.
 *
 * References: kariricode/exception ConfigurationException; ADR-002; ADR-005.
 *
 * @see https://github.com/KaririCode-PHP/exception
 *
 * @api
 */
final class NotificationConfigurationException extends ConfigurationException implements NotificationException
{
    private function __construct(NotificationCode $code, string $message)
    {
        parent::__construct(errorCode: $code, message: $message);
    }

    public static function noChannels(): self
    {
        return new self(NotificationCode::NoChannels, 'A notifier needs at least one channel.');
    }

    public static function duplicateChannel(string $name): self
    {
        return new self(NotificationCode::DuplicateChannel, 'Two channels are named ' . self::quote($name) . '; a name picks one channel.');
    }

    public static function unknownChannel(string $name): self
    {
        return new self(NotificationCode::UnknownChannel, 'The notification asks for channel ' . self::quote($name) . ', which the notifier does not have.');
    }
}
