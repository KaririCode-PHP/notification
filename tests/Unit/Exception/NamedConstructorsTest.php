<?php

declare(strict_types=1);

namespace KaririCode\Notification\Tests\Unit\Exception;

use KaririCode\Contract\Exception\Configuration;
use KaririCode\Contract\Exception\Validation;
use KaririCode\Notification\Exception\DuplicateChannelException;
use KaririCode\Notification\Exception\InvalidChannelListException;
use KaririCode\Notification\Exception\InvalidChannelNameException;
use KaririCode\Notification\Exception\InvalidNotificationTypeException;
use KaririCode\Notification\Exception\InvalidRecipientIdException;
use KaririCode\Notification\Exception\InvalidRetryException;
use KaririCode\Notification\Exception\NoChannelsException;
use KaririCode\Notification\Exception\NotificationCode;
use KaririCode\Notification\Exception\NotificationException;
use KaririCode\Notification\Exception\UnknownChannelException;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use ReflectionProperty;

/**
 * Each named constructor of each final exception: its code, its family,
 * its message and its typed data (KaririCode Specification 4.8.1 §8.4,
 * ADR-006). A message states the rule and repeats no value it was given
 * (E-047).
 */
#[CoversClass(InvalidRecipientIdException::class)]
#[CoversClass(InvalidChannelNameException::class)]
#[CoversClass(InvalidNotificationTypeException::class)]
#[CoversClass(InvalidChannelListException::class)]
#[CoversClass(InvalidRetryException::class)]
#[CoversClass(NoChannelsException::class)]
#[CoversClass(DuplicateChannelException::class)]
#[CoversClass(UnknownChannelException::class)]
#[CoversClass(NotificationCode::class)]
final class NamedConstructorsTest extends TestCase
{
    /** @return iterable<string, array{\Closure(): NotificationException, NotificationCode, class-string, string, array<string, mixed>}> */
    public static function constructors(): iterable
    {
        yield 'InvalidRecipientIdException::malformed' => [static fn(): NotificationException => InvalidRecipientIdException::malformed(), NotificationCode::InvalidRecipientId, Validation::class, '[NT_4200] A recipient id must be 1 to 256 bytes of UTF-8 without control characters.', []];
        yield 'InvalidChannelNameException::malformed' => [static fn(): NotificationException => InvalidChannelNameException::malformed(channel: 'Push'), NotificationCode::InvalidChannelName, Configuration::class, '[NT_4201] The channel name "Push" breaks the rule: a lowercase letter, then up to 31 lowercase letters, digits, underscores and hyphens.', ['channel' => 'Push']];
        yield 'InvalidNotificationTypeException::malformed' => [static fn(): NotificationException => InvalidNotificationTypeException::malformed(type: 'invoice paid'), NotificationCode::InvalidType, Configuration::class, '[NT_4202] The notification type "invoice paid" breaks the rule: 1 to 128 characters of dot-separated segments of letters, digits, underscores and hyphens, such as invoice.paid.', ['type' => 'invoice paid']];
        yield 'InvalidChannelListException::notAChannelName' => [static fn(): NotificationException => InvalidChannelListException::notAChannelName(channel: 'Push'), NotificationCode::InvalidChannelList, Configuration::class, '[NT_4203] The notification asks for "Push", which is not a channel name: a lowercase letter, then up to 31 lowercase letters, digits, underscores and hyphens.', ['channel' => 'Push']];
        yield 'InvalidChannelListException::channelTwice' => [static fn(): NotificationException => InvalidChannelListException::channelTwice(channel: 'Push'), NotificationCode::InvalidChannelList, Configuration::class, '[NT_4203] The notification asks for channel "Push" twice; a channel may appear once.', ['channel' => 'Push']];
        yield 'InvalidRetryException::attemptBelowOne' => [static fn(): NotificationException => InvalidRetryException::attemptBelowOne(), NotificationCode::InvalidRetry, Configuration::class, '[NT_4204] The attempts of a retry are counted from 1.', []];
        yield 'NoChannelsException::forNotifier' => [static fn(): NotificationException => NoChannelsException::forNotifier(), NotificationCode::NoChannels, Configuration::class, '[NT_4220] A notifier needs at least one channel.', []];
        yield 'DuplicateChannelException::named' => [static fn(): NotificationException => DuplicateChannelException::named(channel: 'Push'), NotificationCode::DuplicateChannel, Configuration::class, '[NT_4221] Two channels are named "Push"; a name picks one channel.', ['channel' => 'Push']];
        yield 'UnknownChannelException::named' => [static fn(): NotificationException => UnknownChannelException::named(channel: 'Push'), NotificationCode::UnknownChannel, Configuration::class, '[NT_4222] The notification asks for channel "Push", which the notifier does not have.', ['channel' => 'Push']];
    }

    /**
     * @param \Closure(): NotificationException $build
     * @param class-string $family
     * @param array<string, mixed> $data
     */
    #[Test]
    #[DataProvider('constructors')]
    public function eachNamedConstructorCarriesItsCodeFamilyMessageAndData(\Closure $build, NotificationCode $code, string $family, string $message, array $data): void
    {
        $exception = $build();

        self::assertInstanceOf($family, $exception);
        self::assertSame($code, $exception->errorCode);
        self::assertSame($code->value, $exception->getCode());
        self::assertSame($message, $exception->getMessage());

        foreach ($data as $property => $value) {
            self::assertSame($value, (new ReflectionProperty($exception, $property))->getValue($exception), $property);
        }
    }

    #[Test]
    public function everyCodeIsThrownByANamedConstructor(): void
    {
        $thrown = array_values(array_unique(array_map(static fn(array $row): int => $row[1]->value, iterator_to_array(self::constructors(), false))));

        self::assertSame(array_map(static fn(NotificationCode $code): int => $code->value, NotificationCode::cases()), $thrown);
    }

    #[Test]
    public function theCodesSitInTheBlockOfThePrefix(): void
    {
        self::assertSame('NT', NotificationCode::prefix());
        self::assertSame([4200, 4299], [NotificationCode::block()->first, NotificationCode::block()->last]);
    }
}
