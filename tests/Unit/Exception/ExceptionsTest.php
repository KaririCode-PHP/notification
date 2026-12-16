<?php

declare(strict_types=1);

namespace KaririCode\Notification\Tests\Unit\Exception;

use KaririCode\Exception\ConfigurationException;
use KaririCode\Exception\ValidationException;
use KaririCode\Notification\Exception\InvalidNotificationException;
use KaririCode\Notification\Exception\NotificationCode;
use KaririCode\Notification\Exception\NotificationConfigurationException;
use KaririCode\Notification\Exception\NotificationException;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

#[CoversClass(NotificationCode::class)]
#[CoversClass(InvalidNotificationException::class)]
#[CoversClass(NotificationConfigurationException::class)]
final class ExceptionsTest extends TestCase
{
    /** @return iterable<string, array{NotificationException, NotificationCode, class-string, string}> */
    public static function exceptions(): iterable
    {
        yield 'invalid recipient id' => [InvalidNotificationException::invalidRecipientId(), NotificationCode::InvalidRecipientId, ValidationException::class, 'A recipient id must be 1 to 256 bytes of UTF-8 without control characters.'];
        yield 'invalid channel name' => [InvalidNotificationException::invalidChannelName(), NotificationCode::InvalidChannelName, ValidationException::class, 'A channel name must be 1 to 32 characters: a lowercase letter, then lowercase letters, digits, underscores and hyphens.'];
        yield 'invalid type' => [InvalidNotificationException::invalidType(), NotificationCode::InvalidType, ValidationException::class, 'A notification type must be 1 to 128 characters of dot-separated segments of letters, digits, underscores and hyphens, such as invoice.paid.'];
        yield 'invalid channel list' => [InvalidNotificationException::invalidChannelList('a channel may appear once'), NotificationCode::InvalidChannelList, ValidationException::class, 'The channels a notification asks for must be a list of channel names: a channel may appear once.'];
        yield 'no channels' => [NotificationConfigurationException::noChannels(), NotificationCode::NoChannels, ConfigurationException::class, 'A notifier needs at least one channel.'];
        yield 'duplicate channel' => [NotificationConfigurationException::duplicateChannel('email'), NotificationCode::DuplicateChannel, ConfigurationException::class, 'Two channels are named "email"; a name picks one channel.'];
        yield 'unknown channel' => [NotificationConfigurationException::unknownChannel('sms'), NotificationCode::UnknownChannel, ConfigurationException::class, 'The notification asks for channel "sms", which the notifier does not have.'];
    }

    /** @param class-string $family */
    #[Test]
    #[DataProvider('exceptions')]
    public function eachMistakeCarriesItsCodeFamilyAndMessage(NotificationException $exception, NotificationCode $code, string $family, string $message): void
    {
        self::assertSame($code, $exception->errorCode);
        self::assertSame($code->value, $exception->getCode());
        self::assertInstanceOf($family, $exception);
        self::assertSame('[NT_' . $code->value . '] ' . $message, $exception->getMessage());
    }

    #[Test]
    public function everyCodeIsThrownByANamedConstructor(): void
    {
        $thrown = array_map(static fn(array $case): int => $case[1]->value, iterator_to_array(self::exceptions(), false));

        self::assertSame(array_map(static fn(NotificationCode $code): int => $code->value, NotificationCode::cases()), $thrown);
    }

    #[Test]
    public function theCodesSitInTheBlockOfThePrefix(): void
    {
        self::assertSame('NT', NotificationCode::prefix());
        self::assertSame([4200, 4299], [NotificationCode::block()->first, NotificationCode::block()->last]);
    }
}
