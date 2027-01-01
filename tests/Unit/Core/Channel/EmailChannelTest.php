<?php

declare(strict_types=1);

namespace KaririCode\Notification\Tests\Unit\Core\Channel;

use KaririCode\Email\Address;
use KaririCode\Email\Core\Smtp\SmtpReply;
use KaririCode\Email\Core\Transport\InMemoryTransport;
use KaririCode\Email\Exception\AuthenticationFailedException;
use KaririCode\Email\Exception\ConnectFailedException;
use KaririCode\Email\Exception\DeliveryDeferredException;
use KaririCode\Email\Exception\DeliveryRejectedException;
use KaririCode\Email\Exception\DeliveryUncertainException;
use KaririCode\Email\Exception\InvalidMessageException;
use KaririCode\Email\Exception\MailException;
use KaririCode\Email\Exception\SmtpTimeoutException;
use KaririCode\Email\SentMessage;
use KaririCode\Notification\Core\Channel\EmailChannel;
use KaririCode\Notification\Core\Result\ChannelResult;
use KaririCode\Notification\Core\Result\ChannelStatus;
use KaririCode\Notification\Core\Result\SkipReason;
use KaririCode\Notification\Exception\InvalidChannelNameException;
use KaririCode\Notification\Recipient;
use KaririCode\Notification\Tests\Support\BrokenContent;
use KaririCode\Notification\Tests\Support\FailingTransport;
use KaririCode\Notification\Tests\Support\InvoicePaid;
use KaririCode\Notification\Tests\Support\PlainNotice;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use stdClass;

#[CoversClass(EmailChannel::class)]
final class EmailChannelTest extends TestCase
{
    #[Test]
    public function sendsTheNotificationsEmailToTheRoutesAddress(): void
    {
        $transport = new InMemoryTransport();
        $ana = Recipient::of('user:42')->withRoute('email', new Address('ana@example.net', 'Ana Souza'));

        $result = new EmailChannel($transport)->send(new InvoicePaid(), $ana);

        self::assertSame([ChannelStatus::Sent, 'email'], [$result->status, $result->channel]);
        self::assertInstanceOf(SentMessage::class, $result->receipt);
        self::assertSame(['ana@example.net'], array_map(static fn(Address $address): string => $address->address, $result->receipt->recipients));
        self::assertSame('Invoice 1042 is paid', $transport->emails[0]->subject);
    }

    #[Test]
    public function aNotificationWithoutEmailContentIsSkipped(): void
    {
        $transport = new InMemoryTransport();
        $ana = Recipient::of('u')->withRoute('email', new Address('ana@example.net'));

        self::assertEquals(ChannelResult::skipped('email', SkipReason::NotSupported), new EmailChannel($transport)->send(new PlainNotice(['email']), $ana));
        self::assertSame([], $transport->emails);
    }

    #[Test]
    #[Group('fail-closed')]
    public function aRecipientWithoutAnAddressIsSkipped(): void
    {
        $channel = new EmailChannel(new InMemoryTransport());

        self::assertEquals(ChannelResult::skipped('email', SkipReason::NoRoute), $channel->send(new InvoicePaid(), Recipient::of('u')));
        self::assertEquals(ChannelResult::skipped('email', SkipReason::NoRoute), $channel->send(new InvoicePaid(), Recipient::of('u')->withRoute('email', new stdClass())));
    }

    #[Test]
    public function theChannelReadsTheRouteUnderItsOwnName(): void
    {
        $transport = new InMemoryTransport();
        $ana = Recipient::of('u')->withRoute('email', new Address('ana@example.net'))->withRoute('billing', new Address('billing@acme.example'));

        $result = new EmailChannel($transport, 'billing')->send(new InvoicePaid(), $ana);

        self::assertSame('billing', $result->channel);
        self::assertInstanceOf(SentMessage::class, $result->receipt);
        self::assertSame(['billing@acme.example'], array_map(static fn(Address $address): string => $address->address, $result->receipt->recipients));
    }

    /** @return iterable<string, array{MailException}> */
    public static function passingFailures(): iterable
    {
        yield 'deferred by the server' => [DeliveryDeferredException::byReply('RCPT', new SmtpReply(451, ['4.3.0 try again later']))];
        yield 'no connection' => [ConnectFailedException::withError(111)];
        yield 'a timeout' => [SmtpTimeoutException::after(30.0)];
    }

    #[Test]
    #[DataProvider('passingFailures')]
    public function aFailureIsRetryableWhenAnotherAttemptCanHelp(MailException $failure): void
    {
        $ana = Recipient::of('u')->withRoute('email', new Address('ana@example.net'));

        self::assertEquals(ChannelResult::failed('email', $failure, true), new EmailChannel(new FailingTransport($failure))->send(new InvoicePaid(), $ana));
    }

    /** @return iterable<string, array{MailException}> */
    public static function finalFailures(): iterable
    {
        yield 'rejected by the server' => [DeliveryRejectedException::byReply('RCPT', new SmtpReply(550, ['5.1.1 no such user']))];
        yield 'credentials refused' => [AuthenticationFailedException::rejected(new SmtpReply(535, ['5.7.8 bad credentials']))];
    }

    #[Test]
    #[Group('fail-closed')]
    #[DataProvider('finalFailures')]
    public function aRefusedEmailIsNeverRetryable(MailException $failure): void
    {
        $ana = Recipient::of('u')->withRoute('email', new Address('ana@example.net'));

        self::assertEquals(ChannelResult::failed('email', $failure, false), new EmailChannel(new FailingTransport($failure))->send(new InvoicePaid(), $ana));
    }

    /** The server took the data and its reply was lost: nobody knows, and a second attempt could be a second copy. */
    #[Test]
    #[Group('fail-closed')]
    public function anEmailThatTheServerDidNotConfirmIsUnconfirmedAndFinal(): void
    {
        $failure = DeliveryUncertainException::afterData(new RuntimeException('connection reset'));
        $ana = Recipient::of('u')->withRoute('email', new Address('ana@example.net'));

        self::assertEquals(ChannelResult::unconfirmed('email', $failure, false), new EmailChannel(new FailingTransport($failure))->send(new InvoicePaid(), $ana));
    }

    #[Test]
    #[Group('fail-closed')]
    public function anEmailThatBreaksARuleIsAFinalFailure(): void
    {
        $ana = Recipient::of('u')->withRoute('email', new Address('ana@example.net'));

        $result = new EmailChannel(new InMemoryTransport())->send(new BrokenContent(), $ana);

        self::assertSame([ChannelStatus::Failed, false], [$result->status, $result->retryable]);
        self::assertInstanceOf(InvalidMessageException::class, $result->failure);
    }

    #[Test]
    public function theNameFollowsTheChannelRule(): void
    {
        self::assertSame('email', new EmailChannel(new InMemoryTransport())->name());

        $this->expectExceptionObject(InvalidChannelNameException::malformed('E-mail'));

        new EmailChannel(new InMemoryTransport(), 'E-mail');
    }
}
