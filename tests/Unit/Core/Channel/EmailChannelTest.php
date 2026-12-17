<?php

declare(strict_types=1);

namespace KaririCode\Notification\Tests\Unit\Core\Channel;

use KaririCode\Email\Address;
use KaririCode\Email\Core\Smtp\SmtpReply;
use KaririCode\Email\Core\Transport\InMemoryTransport;
use KaririCode\Email\Exception\AuthenticationFailedException;
use KaririCode\Email\Exception\ConnectionFailedException;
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
use KaririCode\Notification\Exception\InvalidNotificationException;
use KaririCode\Notification\Recipient;
use KaririCode\Notification\Tests\Support\BrokenContent;
use KaririCode\Notification\Tests\Support\FailingTransport;
use KaririCode\Notification\Tests\Support\InvoicePaid;
use KaririCode\Notification\Tests\Support\PlainNotice;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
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

    /** @return iterable<string, array{MailException, bool}> */
    public static function failures(): iterable
    {
        $reply = new SmtpReply(451, ['4.3.0 try again later']);

        yield 'deferred by the server' => [DeliveryDeferredException::byReply('RCPT', $reply), true];
        yield 'no connection' => [ConnectionFailedException::connectFailed(111), true];
        yield 'a timeout' => [SmtpTimeoutException::after(30.0), true];
        yield 'rejected by the server' => [DeliveryRejectedException::byReply('RCPT', new SmtpReply(550, ['5.1.1 no such user'])), false];
        yield 'credentials refused' => [AuthenticationFailedException::rejected(new SmtpReply(535, ['5.7.8 bad credentials'])), false];
        yield 'taken but not confirmed' => [DeliveryUncertainException::afterData(new RuntimeException('connection reset')), false];
    }

    #[Test]
    #[DataProvider('failures')]
    public function aFailureIsRetryableWhenAnotherAttemptCanHelp(MailException $failure, bool $retryable): void
    {
        $ana = Recipient::of('u')->withRoute('email', new Address('ana@example.net'));

        self::assertEquals(ChannelResult::failed('email', $failure, $retryable), new EmailChannel(new FailingTransport($failure))->send(new InvoicePaid(), $ana));
    }

    #[Test]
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

        $this->expectExceptionObject(InvalidNotificationException::invalidChannelName());

        new EmailChannel(new InMemoryTransport(), 'E-mail');
    }
}
