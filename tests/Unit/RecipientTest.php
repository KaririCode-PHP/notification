<?php

declare(strict_types=1);

namespace KaririCode\Notification\Tests\Unit;

use KaririCode\Email\Address;
use KaririCode\Notification\Exception\InvalidChannelNameException;
use KaririCode\Notification\Exception\InvalidRecipientIdException;
use KaririCode\Notification\Recipient;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use stdClass;

#[CoversClass(Recipient::class)]
final class RecipientTest extends TestCase
{
    #[Test]
    public function aRecipientHasAnIdAndOneRoutePerChannel(): void
    {
        $address = new Address('ana@example.net', 'Ana Souza');
        $other = new Address('ana.souza@example.net');
        $ana = Recipient::of('user:42')->withRoute('email', $address);

        self::assertSame('user:42', $ana->id);
        self::assertSame($address, $ana->route('email'));
        self::assertNull($ana->route('webhook'));
        self::assertSame(['email' => $other], $ana->withRoute('email', $other)->routes, 'a new route replaces the old one');
        self::assertSame(['email' => $address], $ana->routes, 'the recipient it came from is unchanged');
    }

    #[Test]
    public function routesKeepTheOrderTheyWereAddedIn(): void
    {
        $a = new stdClass();
        $b = new stdClass();

        self::assertSame(['sms' => $a, 'push' => $b], Recipient::of('u')->withRoute('sms', $a)->withRoute('push', $b)->routes);
    }

    /** @return iterable<string, array{string}> */
    public static function invalidIds(): iterable
    {
        yield 'empty' => [''];
        yield 'over 256 bytes' => [str_repeat('a', 257)];
        yield 'a line break' => ["user\n42"];
        yield 'a NUL byte' => ["user\x0042"];
        yield 'not UTF-8' => ["user\xB1"];
    }

    #[Test]
    #[Group('fail-closed')]
    #[DataProvider('invalidIds')]
    public function anIdBreakingTheRuleIsRefused(string $id): void
    {
        $this->expectExceptionObject(InvalidRecipientIdException::malformed());

        Recipient::of($id);
    }

    #[Test]
    public function anIdMayBeAnyLineOfUtf8UpTo256Bytes(): void
    {
        self::assertSame('José da Silva <user:42>', Recipient::of('José da Silva <user:42>')->id);
        self::assertSame(str_repeat('a', 256), Recipient::of(str_repeat('a', 256))->id);
    }

    /** @return iterable<string, array{string}> */
    public static function invalidChannelNames(): iterable
    {
        yield 'empty' => [''];
        yield 'a capital' => ['Email'];
        yield 'a leading digit' => ['1email'];
        yield 'a space' => ['e mail'];
        yield 'a dot' => ['e.mail'];
        yield 'over 32 characters' => ['a' . str_repeat('b', 32)];
    }

    #[Test]
    #[DataProvider('invalidChannelNames')]
    public function aChannelNameBreakingTheRuleIsRefused(string $channel): void
    {
        $this->expectExceptionObject(InvalidChannelNameException::malformed($channel));

        Recipient::of('u')->withRoute($channel, new stdClass());
    }

    #[Test]
    public function aChannelNameMayHaveDigitsUnderscoresAndHyphens(): void
    {
        $route = new stdClass();
        $name = 'a' . str_repeat('b', 31);

        self::assertSame($route, Recipient::of('u')->withRoute('push_v2-beta', $route)->route('push_v2-beta'));
        self::assertSame($route, Recipient::of('u')->withRoute($name, $route)->route($name));
    }
}
