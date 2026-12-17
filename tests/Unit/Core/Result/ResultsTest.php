<?php

declare(strict_types=1);

namespace KaririCode\Notification\Tests\Unit\Core\Result;

use DateTimeImmutable;
use KaririCode\Notification\Core\Result\ChannelResult;
use KaririCode\Notification\Core\Result\ChannelStatus;
use KaririCode\Notification\Core\Result\NotificationResult;
use KaririCode\Notification\Core\Result\SkipReason;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use stdClass;

#[CoversClass(ChannelResult::class)]
#[CoversClass(NotificationResult::class)]
#[CoversClass(ChannelStatus::class)]
#[CoversClass(SkipReason::class)]
final class ResultsTest extends TestCase
{
    #[Test]
    public function eachStatusHasItsResult(): void
    {
        $receipt = new stdClass();
        $failure = new RuntimeException('down');
        $at = new DateTimeImmutable('2026-12-16 12:05:00 UTC');

        self::assertEquals(['email', ChannelStatus::Sent, null, $receipt, null, false, null], self::fields(ChannelResult::sent('email', $receipt)));
        self::assertEquals(['email', ChannelStatus::Sent, null, null, null, false, null], self::fields(ChannelResult::sent('email')));
        self::assertEquals(['sms', ChannelStatus::Skipped, SkipReason::NoRoute, null, null, false, null], self::fields(ChannelResult::skipped('sms', SkipReason::NoRoute)));
        self::assertEquals(['webhook', ChannelStatus::Failed, null, null, $failure, true, $at], self::fields(ChannelResult::failed('webhook', $failure, true, $at)));
        self::assertEquals(['webhook', ChannelStatus::Failed, null, null, $failure, true, null], self::fields(ChannelResult::failed('webhook', $failure, true)));
    }

    #[Test]
    public function aFinalFailureHasNoTimeToTryAgain(): void
    {
        $failed = ChannelResult::failed('webhook', new RuntimeException('gone'), false, new DateTimeImmutable());

        self::assertFalse($failed->retryable);
        self::assertNull($failed->retryAt);
    }

    #[Test]
    public function aResultSaysWhetherAChannelSentAndWhichFailed(): void
    {
        $sent = ChannelResult::sent('email');
        $skipped = ChannelResult::skipped('sms', SkipReason::OptedOut);
        $transient = ChannelResult::failed('webhook', new RuntimeException('busy'), true);
        $final = ChannelResult::failed('push', new RuntimeException('no token'), false);

        $result = new NotificationResult('invoice.paid', 'user:42', [$skipped, $transient, $sent, $final]);

        self::assertTrue($result->delivered());
        self::assertSame([$transient, $final], $result->failures());
        self::assertSame([$transient], $result->retryable());
        self::assertSame(['invoice.paid', 'user:42'], [$result->type, $result->recipient]);
    }

    #[Test]
    public function aResultWithoutASentChannelIsNotDelivered(): void
    {
        $result = new NotificationResult('invoice.paid', 'u', [ChannelResult::skipped('sms', SkipReason::NoRoute), ChannelResult::failed('email', new RuntimeException('x'), false)]);

        self::assertFalse($result->delivered());
        self::assertFalse(new NotificationResult('invoice.paid', 'u', [])->delivered());
        self::assertSame([], new NotificationResult('invoice.paid', 'u', [ChannelResult::sent('email')])->failures());
    }

    #[Test]
    public function theValuesOfTheEnumsAreStable(): void
    {
        self::assertSame(['sent', 'skipped', 'failed'], array_map(static fn(ChannelStatus $status): string => $status->value, ChannelStatus::cases()));
        self::assertSame(['not_supported', 'no_route', 'opted_out', 'not_needed'], array_map(static fn(SkipReason $reason): string => $reason->value, SkipReason::cases()));
    }

    /** @return list<mixed> */
    private static function fields(ChannelResult $result): array
    {
        return [$result->channel, $result->status, $result->skipReason, $result->receipt, $result->failure, $result->retryable, $result->retryAt];
    }
}
