<?php

declare(strict_types=1);

namespace KaririCode\Notification\Tests\Unit\Core\Result;

use DateTimeImmutable;
use KaririCode\Notification\Core\Result\ChannelResult;
use KaririCode\Notification\Core\Result\ChannelStatus;
use KaririCode\Notification\Core\Result\NotificationResult;
use KaririCode\Notification\Core\Result\Retry;
use KaririCode\Notification\Core\Result\SkipReason;
use KaririCode\Notification\Exception\InvalidRetryException;
use KaririCode\Notification\Strategy;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use stdClass;

#[CoversClass(ChannelResult::class)]
#[CoversClass(NotificationResult::class)]
#[CoversClass(ChannelStatus::class)]
#[CoversClass(SkipReason::class)]
#[CoversClass(Retry::class)]
#[CoversClass(Strategy::class)]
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
    #[Group('fail-closed')]
    public function onlyAnUnconfirmedFailureSaysThatTheMessageMayHaveArrived(): void
    {
        $failure = new RuntimeException('no answer');
        $at = new DateTimeImmutable('2026-12-16 12:05:00 UTC');
        $unconfirmed = ChannelResult::unconfirmed('webhook', $failure, true, $at);

        self::assertEquals(['webhook', ChannelStatus::Failed, null, null, $failure, true, $at], self::fields($unconfirmed));
        self::assertTrue($unconfirmed->unconfirmed);
        self::assertNull(ChannelResult::unconfirmed('email', $failure, false, $at)->retryAt, 'a final failure has no time to try again');
        self::assertSame([false, false, false], array_column([ChannelResult::failed('email', $failure, true), ChannelResult::sent('email'), ChannelResult::skipped('email', SkipReason::NoRoute)], 'unconfirmed'));
    }

    /** @return iterable<string, array{Strategy, list<ChannelResult>, list<string>|null}> what each strategy leaves to be tried */
    public static function leftToTry(): iterable
    {
        $busy = ChannelResult::failed('push', new RuntimeException('busy'), true);
        $lost = ChannelResult::unconfirmed('webhook', new RuntimeException('lost'), true);
        $gone = ChannelResult::failed('sms', new RuntimeException('gone'), false);
        $sent = ChannelResult::sent('email');

        yield 'All tries every retryable channel again, also when another one sent' => [Strategy::All, [$busy, $sent, $lost, $gone], ['push', 'webhook']];
        yield 'FirstSuccess has nothing to try after a channel sent, although one before it failed' => [Strategy::FirstSuccess, [$busy, $sent], null];
        yield 'FirstSuccess tries again while none sent, also an unconfirmed one' => [Strategy::FirstSuccess, [$busy, $lost, $gone], ['push', 'webhook']];
        yield 'AtMostOne has nothing to try after one that may have sent' => [Strategy::AtMostOne, [$busy, $lost], null];
        yield 'AtMostOne tries again what certainly did not arrive' => [Strategy::AtMostOne, [$busy, $gone], ['push']];
        yield 'nothing is retryable' => [Strategy::All, [$gone, $sent], null];
        yield 'no channel' => [Strategy::All, [], null];
    }

    /**
     * @param list<ChannelResult> $channels
     * @param list<string>|null $left
     */
    #[Test]
    #[Group('fail-closed')]
    #[DataProvider('leftToTry')]
    public function aResultSaysWhatIsStillToBeTried(Strategy $strategy, array $channels, ?array $left): void
    {
        $retry = new NotificationResult('invoice.paid', 'u', $channels, $strategy, 3)->retry();

        self::assertEquals($left === null ? null : new Retry($left, $strategy, 4), $retry);
    }

    #[Test]
    public function aRetryWaitsForTheLastOfItsChannels(): void
    {
        $at = static fn(string $time): DateTimeImmutable => new DateTimeImmutable("2026-12-16 {$time} UTC");
        $busy = static fn(string $channel, ?DateTimeImmutable $when = null): ChannelResult => ChannelResult::failed($channel, new RuntimeException('busy'), true, $when);

        $retry = new NotificationResult('invoice.paid', 'u', [$busy('a', $at('12:05:00')), $busy('b', $at('12:20:00')), $busy('c'), $busy('d', $at('12:10:00'))])->retry();

        self::assertEquals($at('12:20:00'), $retry?->at);
    }

    #[Test]
    #[Group('fail-closed')]
    public function theAttemptsOfARetryAreCountedFromOne(): void
    {
        self::assertSame(1, new Retry(['email'], attempt: 1)->attempt);

        $this->expectExceptionObject(InvalidRetryException::attemptBelowOne());

        new Retry(['email'], attempt: 0);
    }

    #[Test]
    public function theValuesOfTheEnumsAreStable(): void
    {
        self::assertSame(['sent', 'skipped', 'failed'], array_map(static fn(ChannelStatus $status): string => $status->value, ChannelStatus::cases()));
        self::assertSame(['not_supported', 'no_route', 'opted_out', 'not_needed', 'may_duplicate'], array_map(static fn(SkipReason $reason): string => $reason->value, SkipReason::cases()));
    }

    /** @return list<mixed> */
    private static function fields(ChannelResult $result): array
    {
        return [$result->channel, $result->status, $result->skipReason, $result->receipt, $result->failure, $result->retryable, $result->retryAt];
    }
}
