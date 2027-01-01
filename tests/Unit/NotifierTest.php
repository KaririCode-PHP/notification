<?php

declare(strict_types=1);

namespace KaririCode\Notification\Tests\Unit;

use KaririCode\Email\Address;
use KaririCode\Email\Core\Transport\InMemoryTransport;
use KaririCode\Email\Exception\DeliveryUncertainException;
use KaririCode\Notification\AllowAll;
use KaririCode\Notification\Core\Channel\CountsAttempts;
use KaririCode\Notification\Core\Channel\EmailChannel;
use KaririCode\Notification\Core\Channel\InMemoryChannel;
use KaririCode\Notification\Core\Result\ChannelResult;
use KaririCode\Notification\Core\Result\ChannelStatus;
use KaririCode\Notification\Core\Result\NotificationResult;
use KaririCode\Notification\Core\Result\Retry;
use KaririCode\Notification\Core\Result\SkipReason;
use KaririCode\Notification\Exception\DuplicateChannelException;
use KaririCode\Notification\Exception\InvalidChannelListException;
use KaririCode\Notification\Exception\InvalidChannelNameException;
use KaririCode\Notification\Exception\InvalidNotificationTypeException;
use KaririCode\Notification\Exception\NoChannelsException;
use KaririCode\Notification\Exception\NotificationCode;
use KaririCode\Notification\Exception\NotificationConfigurationException;
use KaririCode\Notification\Exception\NotificationException;
use KaririCode\Notification\Exception\UnknownChannelException;
use KaririCode\Notification\Notification;
use KaririCode\Notification\Notifier;
use KaririCode\Notification\Preferences;
use KaririCode\Notification\Recipient;
use KaririCode\Notification\Strategy;
use KaririCode\Notification\Tests\Support\FailingTransport;
use KaririCode\Notification\Tests\Support\InvoicePaid;
use KaririCode\Notification\Tests\Support\PlainNotice;
use KaririCode\Notification\Tests\Support\Refusing;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use RuntimeException;

#[CoversClass(Notifier::class)]
#[CoversClass(AllowAll::class)]
#[CoversClass(Strategy::class)]
final class NotifierTest extends TestCase
{
    #[Test]
    public function everyChannelAskedForIsTriedInTheOrderAsked(): void
    {
        $sms = new InMemoryChannel('sms');
        $push = new InMemoryChannel('push');
        $notice = new PlainNotice(['push', 'sms']);
        $ana = Recipient::of('user:42');

        $result = new Notifier([$sms, $push])->notify($ana, $notice);

        self::assertSame(['push', 'sms'], array_map(static fn(ChannelResult $channel): string => $channel->channel, $result->channels));
        self::assertSame([ChannelStatus::Sent, ChannelStatus::Sent], array_map(static fn(ChannelResult $channel): ChannelStatus => $channel->status, $result->channels));
        self::assertSame(['system.notice', 'user:42'], [$result->type, $result->recipient]);
        self::assertSame([['notification' => $notice, 'recipient' => $ana]], $sms->sent);
        self::assertCount(1, $push->sent);
    }

    #[Test]
    public function aChannelTheNotificationDoesNotAskForIsLeftAlone(): void
    {
        $sms = new InMemoryChannel('sms');
        $push = new InMemoryChannel('push');

        $result = new Notifier([$sms, $push])->notify(Recipient::of('u'), new PlainNotice(['sms']));

        self::assertCount(1, $result->channels);
        self::assertSame([], $push->sent);
    }

    #[Test]
    public function firstSuccessStopsAtTheFirstChannelThatSends(): void
    {
        $email = new EmailChannel(new InMemoryTransport());
        $sms = new InMemoryChannel('sms');
        $push = new InMemoryChannel('push');
        $notice = new InvoicePaid(channels: ['email', 'sms', 'push']);

        $result = new Notifier([$email, $sms, $push])->notify(Recipient::of('u'), $notice, Strategy::FirstSuccess);

        self::assertEquals([
            ChannelResult::skipped('email', SkipReason::NoRoute),
            ChannelResult::sent('sms'),
            ChannelResult::skipped('push', SkipReason::NotNeeded),
        ], $result->channels);
        self::assertSame([], $push->sent);
    }

    /** The server may have the email, but nobody knows: the next channel is tried, and a copy can arrive there. */
    #[Test]
    public function firstSuccessGoesOnAfterAnUnconfirmedEmail(): void
    {
        $unconfirmed = DeliveryUncertainException::afterData(new RuntimeException('connection reset'));
        $ana = Recipient::of('u')->withRoute('email', new Address('ana@example.net'));
        $notifier = new Notifier([new EmailChannel(new FailingTransport($unconfirmed)), new InMemoryChannel('sms')]);

        $result = $notifier->notify($ana, new InvoicePaid(channels: ['email', 'sms']), Strategy::FirstSuccess);

        self::assertEquals([ChannelResult::unconfirmed('email', $unconfirmed, false), ChannelResult::sent('sms')], $result->channels);
    }

    #[Test]
    public function allTriesEveryChannelEvenAfterOneSends(): void
    {
        $sms = new InMemoryChannel('sms');
        $push = new InMemoryChannel('push');

        $result = new Notifier([$sms, $push])->notify(Recipient::of('u'), new PlainNotice(['sms', 'push']), Strategy::All);

        self::assertSame([ChannelStatus::Sent, ChannelStatus::Sent], array_map(static fn(ChannelResult $channel): ChannelStatus => $channel->status, $result->channels));
    }

    #[Test]
    #[Group('fail-closed')]
    public function preferencesAreAskedBeforeEachChannel(): void
    {
        $sms = new InMemoryChannel('sms');
        $push = new InMemoryChannel('push');
        $preferences = new Refusing('sms');

        $result = new Notifier([$sms, $push], $preferences)->notify(Recipient::of('user:42'), new PlainNotice(['sms', 'push']));

        self::assertEquals([ChannelResult::skipped('sms', SkipReason::OptedOut), ChannelResult::sent('push')], $result->channels);
        self::assertSame(['user:42 system.notice sms', 'user:42 system.notice push'], $preferences->asked);
        self::assertSame([], $sms->sent);
    }

    #[Test]
    #[Group('fail-closed')]
    public function anOptedOutChannelDoesNotCountAsSentForFirstSuccess(): void
    {
        $result = new Notifier([new InMemoryChannel('sms'), new InMemoryChannel('push')], new Refusing('sms'))
            ->notify(Recipient::of('u'), new PlainNotice(['sms', 'push']), Strategy::FirstSuccess);

        self::assertEquals([ChannelResult::skipped('sms', SkipReason::OptedOut), ChannelResult::sent('push')], $result->channels);
    }

    #[Test]
    public function channelsAfterTheFirstSuccessAreNotOfferedToThePreferences(): void
    {
        $preferences = new Refusing();

        new Notifier([new InMemoryChannel('sms'), new InMemoryChannel('push')], $preferences)
            ->notify(Recipient::of('u'), new PlainNotice(['sms', 'push']), Strategy::FirstSuccess);

        self::assertSame(['u system.notice sms'], $preferences->asked);
    }

    #[Test]
    public function aNotificationMayAskForNoChannel(): void
    {
        $result = new Notifier([new InMemoryChannel('sms')])->notify(Recipient::of('u'), new PlainNotice([]));

        self::assertEquals(new NotificationResult('system.notice', 'u', []), $result);
    }

    #[Test]
    public function aNotifierNeedsAChannel(): void
    {
        $this->expectExceptionObject(NoChannelsException::forNotifier());

        new Notifier([]);
    }

    #[Test]
    public function twoChannelsMayNotShareAName(): void
    {
        $this->expectExceptionObject(DuplicateChannelException::named('email'));

        new Notifier([new InMemoryChannel('email'), new InMemoryChannel('sms'), new InMemoryChannel('email')]);
    }

    #[Test]
    public function aChannelOfTheApplicationMustHaveAValidName(): void
    {
        $badlyNamed = new class implements \KaririCode\Notification\Core\Channel\Channel {
            public function name(): string
            {
                return 'Bad Name';
            }

            public function send(\KaririCode\Notification\Notification $notification, Recipient $recipient): ChannelResult
            {
                return ChannelResult::sent('Bad Name');
            }
        };

        $this->expectExceptionObject(InvalidChannelNameException::malformed('Bad Name'));

        new Notifier([$badlyNamed]);
    }

    #[Test]
    #[Group('fail-closed')]
    public function aChannelTheNotifierLacksIsAMistakeOfTheSetup(): void
    {
        $sms = new InMemoryChannel('sms');

        try {
            new Notifier([$sms])->notify(Recipient::of('u'), new PlainNotice(['sms', 'fax']));
            self::fail('an unknown channel was accepted');
        } catch (NotificationConfigurationException $e) {
            self::assertEquals(UnknownChannelException::named('fax'), $e);
        }

        self::assertSame([], $sms->sent, 'the list is checked before any channel is tried');
    }

    /** @return iterable<string, array{list<string>, InvalidChannelListException}> */
    public static function invalidLists(): iterable
    {
        yield 'a name that is not one' => [['sms', 'Push'], InvalidChannelListException::notAChannelName('Push')];
        yield 'an empty name' => [[''], InvalidChannelListException::notAChannelName('')];
        yield 'a channel twice' => [['sms', 'sms'], InvalidChannelListException::channelTwice('sms')];
    }

    /** @param list<string> $channels */
    #[Test]
    #[Group('fail-closed')]
    #[DataProvider('invalidLists')]
    public function theListOfChannelsMustBeDistinctNames(array $channels, InvalidChannelListException $failure): void
    {
        $sms = new InMemoryChannel('sms');

        try {
            new Notifier([$sms])->notify(Recipient::of('u'), new PlainNotice($channels));
            self::fail('a malformed list was accepted');
        } catch (InvalidChannelListException $e) {
            self::assertEquals($failure, $e);
        }

        self::assertSame([], $sms->sent, 'the list is checked before any channel is tried');
    }

    /** @return iterable<string, array{string}> */
    public static function invalidTypes(): iterable
    {
        yield 'empty' => [''];
        yield 'a space' => ['invoice paid'];
        yield 'an empty segment' => ['invoice..paid'];
        yield 'over 128 characters' => [str_repeat('a', 129)];
    }

    #[Test]
    #[Group('fail-closed')]
    #[DataProvider('invalidTypes')]
    public function theTypeMustBeDotSeparatedSegments(string $type): void
    {
        $sms = new InMemoryChannel('sms');

        try {
            new Notifier([$sms])->notify(Recipient::of('u'), new PlainNotice(['sms'], $type));
            self::fail('a malformed type was accepted');
        } catch (InvalidNotificationTypeException $e) {
            self::assertEquals(InvalidNotificationTypeException::malformed($type), $e);
        }

        self::assertSame([], $sms->sent, 'the type is checked before any channel is tried');
    }

    #[Test]
    public function aTypeMayHaveSegmentsWithCapitalsDigitsUnderscoresAndHyphens(): void
    {
        $notifier = new Notifier([new InMemoryChannel('sms')]);

        self::assertSame('Invoice.Paid-v2_beta.3', $notifier->notify(Recipient::of('u'), new PlainNotice(['sms'], 'Invoice.Paid-v2_beta.3'))->type);
        self::assertSame(str_repeat('a', 128), $notifier->notify(Recipient::of('u'), new PlainNotice(['sms'], str_repeat('a', 128)))->type);
    }

    #[Test]
    public function theDefaultPreferencesAllowEverything(): void
    {
        self::assertTrue(new AllowAll()->allows(Recipient::of('u'), new PlainNotice([]), 'email'));
        self::assertSame(['all', 'first_success', 'at_most_one'], array_map(static fn(Strategy $strategy): string => $strategy->value, Strategy::cases()));
    }

    #[Test]
    public function theEmailOfANotificationReachesTheTransport(): void
    {
        $transport = new InMemoryTransport();
        $ana = Recipient::of('user:42')->withRoute('email', new Address('ana@example.net'));

        $result = new Notifier([new EmailChannel($transport)])->notify($ana, new InvoicePaid(channels: ['email']));

        self::assertTrue($result->delivered());
        self::assertSame('Invoice 1042 is paid', $transport->emails[0]->subject);
    }

    /** The same email with a second copy that is worse than none: no other channel is tried. */
    #[Test]
    #[Group('fail-closed')]
    public function atMostOneStopsAtTheFirstChannelThatMayHaveSent(): void
    {
        $unconfirmed = DeliveryUncertainException::afterData(new RuntimeException('connection reset'));
        $ana = Recipient::of('u')->withRoute('email', new Address('ana@example.net'));
        $sms = new InMemoryChannel('sms');
        $preferences = new Refusing();
        $notifier = new Notifier([new EmailChannel(new FailingTransport($unconfirmed)), $sms], $preferences);

        $result = $notifier->notify($ana, new InvoicePaid(channels: ['email', 'sms']), Strategy::AtMostOne);

        self::assertEquals([ChannelResult::unconfirmed('email', $unconfirmed, false), ChannelResult::skipped('sms', SkipReason::MayDuplicate)], $result->channels);
        self::assertSame([], $sms->sent);
        self::assertSame(['u invoice.paid email'], $preferences->asked);
        self::assertNull($result->retry());
    }

    #[Test]
    public function atMostOneGoesOnAfterAChannelThatCertainlyDidNotSendAndStopsAtOneThatDid(): void
    {
        $notifier = new Notifier([self::failing('push', retryable: true), new InMemoryChannel('sms'), new InMemoryChannel('email')]);

        $result = $notifier->notify(Recipient::of('u'), new PlainNotice(['push', 'sms', 'email']), Strategy::AtMostOne);

        self::assertSame([ChannelStatus::Failed, ChannelStatus::Sent, ChannelStatus::Skipped], array_column($result->channels, 'status'));
        self::assertSame(SkipReason::NotNeeded, $result->channels[2]->skipReason);
    }

    // ── Retries ──────────────────────────────────────────────────────────

    #[Test]
    public function aRetryTriesTheChannelsThatAreLeftWithTheStrategyAndTheNextAttempt(): void
    {
        $push = self::failing('push', retryable: true);
        $sms = self::failing('sms', retryable: true);
        $preferences = new Refusing();
        $notifier = new Notifier([self::failing('fax', retryable: false), $push, $sms], $preferences);
        $notice = new PlainNotice(['fax', 'push', 'sms']);

        $first = $notifier->notify(Recipient::of('u'), $notice, Strategy::FirstSuccess)->retry();
        self::assertNotNull($first);
        $second = $notifier->retry(Recipient::of('u'), $notice, $first);

        self::assertEquals(new Retry(['push', 'sms'], Strategy::FirstSuccess, 2), $first);
        self::assertSame([1, 2], $push->attempts);
        self::assertSame(['push', 'sms'], array_column($second->channels, 'channel'));
        self::assertSame([Strategy::FirstSuccess, 2, 'system.notice', 'u'], [$second->strategy, $second->attempt, $second->type, $second->recipient]);
        self::assertSame(3, $second->retry()?->attempt);
        self::assertSame(['u system.notice fax', 'u system.notice push', 'u system.notice sms', 'u system.notice push', 'u system.notice sms'], $preferences->asked, 'and the preferences are asked again');
    }

    #[Test]
    #[Group('fail-closed')]
    public function aRetryIsCheckedLikeANotification(): void
    {
        $notifier = new Notifier([new InMemoryChannel('sms')]);
        $refusals = [
            'the type' => static fn(): NotificationResult => $notifier->retry(Recipient::of('u'), new PlainNotice([], 'bad type'), new Retry(['sms'])),
            'the channel' => static fn(): NotificationResult => $notifier->retry(Recipient::of('u'), new PlainNotice([]), new Retry(['fax'])),
        ];

        $thrown = [];

        foreach ($refusals as $what => $retry) {
            try {
                $retry();
            } catch (NotificationException $e) {
                $thrown[$what] = $e->errorCode;
            }
        }

        self::assertSame(['the type' => NotificationCode::InvalidType, 'the channel' => NotificationCode::UnknownChannel], $thrown);
    }

    // ── What the application's own code throws ───────────────────────────

    #[Test]
    #[Group('fail-closed')]
    public function preferencesThatThrowSendNothingOnThatChannel(): void
    {
        $down = new RuntimeException('the store of the preferences is down');
        $sms = new InMemoryChannel('sms');

        try {
            new Notifier([$sms], self::throwing($down))->notify(Recipient::of('u'), new PlainNotice(['sms']));
            self::fail('The preferences were taken for a yes.');
        } catch (RuntimeException $e) {
            self::assertSame($down, $e);
        }

        $result = new Notifier([$sms], self::throwing($down), defectsAreResults: true)->notify(Recipient::of('u'), new PlainNotice(['sms']), Strategy::AtMostOne);

        self::assertEquals([ChannelResult::failed('sms', $down, false)], $result->channels);
        self::assertSame([], $sms->sent);
    }

    /** The result of the email was lost with the exception of the SMS channel, and a job that ran again sent a second one. */
    #[Test]
    #[Group('fail-closed')]
    public function anExceptionOfAChannelIsItsFailureWhenDefectsAreResults(): void
    {
        $defect = new \TypeError('a defect of the provider\'s client');
        $email = new InMemoryChannel('email');
        $sms = self::failing('sms', retryable: true, defect: $defect);
        $push = new InMemoryChannel('push');
        $notice = new PlainNotice(['email', 'sms', 'push']);

        $result = new Notifier([$email, $sms, $push], defectsAreResults: true)->notify(Recipient::of('u'), $notice);

        self::assertEquals([ChannelResult::sent('email'), ChannelResult::unconfirmed('sms', $defect, false), ChannelResult::sent('push')], $result->channels);
        self::assertNull($result->retry());


        try {
            new Notifier([$email, $sms, $push])->notify(Recipient::of('u'), $notice);
            self::fail('The defect was hidden although nobody asked for that.');
        } catch (\Throwable $e) {
            self::assertSame($defect, $e);
        }
    }

    /** @return CountsAttempts&object{attempts: list<int>} */
    private static function failing(string $name, bool $retryable, ?\Throwable $defect = null): CountsAttempts
    {
        return new class ($name, $retryable, $defect) implements CountsAttempts {
            /** @var list<int> */
            public array $attempts = [];

            public function __construct(private readonly string $name, private readonly bool $retryable, private readonly ?\Throwable $defect) {}

            public function name(): string
            {
                return $this->name;
            }

            public function send(Notification $notification, Recipient $recipient): ChannelResult
            {
                return $this->attempt(notification: $notification, recipient: $recipient, attempt: 1);
            }

            public function attempt(Notification $notification, Recipient $recipient, int $attempt): ChannelResult
            {
                $this->attempts[] = $attempt;

                return $this->defect === null
                    ? ChannelResult::failed(channel: $this->name, failure: new RuntimeException('busy'), retryable: $this->retryable)
                    : throw $this->defect;
            }
        };
    }

    private static function throwing(\Throwable $failure): Preferences
    {
        return new class ($failure) implements Preferences {
            public function __construct(private readonly \Throwable $failure) {}

            public function allows(Recipient $recipient, Notification $notification, string $channel): bool
            {
                throw $this->failure;
            }
        };
    }
}
