<?php

declare(strict_types=1);

namespace KaririCode\Notification\Tests\Unit\Core\Channel;

use DateTimeImmutable;
use KaririCode\Notification\Core\Channel\WebhookChannel;
use KaririCode\Notification\Core\Result\ChannelResult;
use KaririCode\Notification\Core\Result\ChannelStatus;
use KaririCode\Notification\Core\Result\SkipReason;
use KaririCode\Notification\Exception\InvalidChannelNameException;
use KaririCode\Notification\Recipient;
use KaririCode\Notification\Tests\Support\BrokenContent;
use KaririCode\Notification\Tests\Support\FixedClock;
use KaririCode\Notification\Tests\Support\InvoicePaid;
use KaririCode\Notification\Tests\Support\PlainNotice;
use KaririCode\Notification\Tests\Support\ScriptedSender;
use KaririCode\Webhook\Core\Delivery\DeliveryResult;
use KaririCode\Webhook\Core\Delivery\Dispatcher;
use KaririCode\Webhook\Core\Delivery\Endpoint;
use KaririCode\Webhook\Core\Delivery\EndpointUrl;
use KaririCode\Webhook\Core\Delivery\Outcome;
use KaririCode\Webhook\Core\Delivery\RetrySchedule;
use KaririCode\Webhook\Core\Delivery\WebhookResponse;
use KaririCode\Webhook\Exception\AddressRejectedException;
use KaririCode\Webhook\Exception\ConnectionLostException;
use KaririCode\Webhook\Exception\DeliveryFailedException;
use KaririCode\Webhook\Exception\EndpointGoneException;
use KaririCode\Webhook\Exception\EndpointThrottledException;
use KaririCode\Webhook\Exception\InvalidMessageException;
use KaririCode\Webhook\Secret;
use KaririCode\Webhook\Verifier;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use stdClass;
use Throwable;

#[CoversClass(WebhookChannel::class)]
final class WebhookChannelTest extends TestCase
{
    private const string NOW = '2026-12-16 12:00:00 UTC';

    #[Test]
    public function postsTheNotificationsWebhookToTheRoutesEndpoint(): void
    {
        $secret = Secret::generate();
        $sender = new ScriptedSender(new WebhookResponse(204));
        $acme = Recipient::of('customer:7')->withRoute('webhook', new Endpoint(EndpointUrl::parse('https://hooks.acme.example/in'), $secret));

        $result = self::channel($sender)->send(new InvoicePaid(), $acme);

        self::assertSame([ChannelStatus::Sent, 'webhook'], [$result->status, $result->channel]);
        self::assertInstanceOf(DeliveryResult::class, $result->receipt);
        self::assertSame(Outcome::Delivered, $result->receipt->outcome);
        $request = $sender->requests[0];
        $webhook = new Verifier([$secret], new FixedClock(new DateTimeImmutable(self::NOW)))->verify($request->body, $request->headers);
        self::assertSame('evt_1042', $webhook->id);
        self::assertSame(['invoice' => '1042', 'customer' => 'customer:7'], $webhook->message()->data);
    }

    #[Test]
    public function aNotificationWithoutWebhookContentIsSkipped(): void
    {
        $sender = new ScriptedSender(new WebhookResponse(204));

        self::assertEquals(ChannelResult::skipped('webhook', SkipReason::NotSupported), self::channel($sender)->send(new PlainNotice(['webhook']), self::acme()));
        self::assertSame([], $sender->requests);
    }

    #[Test]
    #[Group('fail-closed')]
    public function aRecipientWithoutAnEndpointIsSkipped(): void
    {
        $channel = self::channel(new ScriptedSender(new WebhookResponse(204)));

        self::assertEquals(ChannelResult::skipped('webhook', SkipReason::NoRoute), $channel->send(new InvoicePaid(), Recipient::of('u')));
        self::assertEquals(ChannelResult::skipped('webhook', SkipReason::NoRoute), $channel->send(new InvoicePaid(), Recipient::of('u')->withRoute('webhook', new stdClass())));
    }

    #[Test]
    public function aFailureTheScheduleRetriesIsRetryableAtItsTime(): void
    {
        $result = self::channel(new ScriptedSender(new WebhookResponse(500)))->send(new InvoicePaid(), self::acme());

        self::assertSame([ChannelStatus::Failed, true], [$result->status, $result->retryable]);
        self::assertEquals(DeliveryFailedException::status(500), $result->failure);
        self::assertEquals(new DateTimeImmutable('2026-12-16 12:00:05 UTC'), $result->retryAt);
    }

    #[Test]
    public function aThrottledEndpointIsRetryableLater(): void
    {
        $result = self::channel(new ScriptedSender(new WebhookResponse(429, '120')))->send(new InvoicePaid(), self::acme());

        self::assertSame([ChannelStatus::Failed, true], [$result->status, $result->retryable]);
        self::assertEquals(EndpointThrottledException::status(429), $result->failure);
        self::assertEquals(new DateTimeImmutable('2026-12-16 12:02:00 UTC'), $result->retryAt);
    }

    #[Test]
    public function aLostConnectionIsRetryable(): void
    {
        $lost = ConnectionLostException::beforeResponse();
        $result = self::channel(new ScriptedSender($lost))->send(new InvoicePaid(), self::acme());

        self::assertSame([ChannelStatus::Failed, true, $lost], [$result->status, $result->retryable, $result->failure]);
    }

    /** @return iterable<string, array{WebhookResponse|Throwable, Throwable}> */
    public static function finalFailures(): iterable
    {
        yield 'gone' => [new WebhookResponse(410), EndpointGoneException::gone()];
        yield 'a refused address' => [AddressRejectedException::notPermitted(), AddressRejectedException::notPermitted()];
    }

    #[Test]
    #[Group('fail-closed')]
    #[\PHPUnit\Framework\Attributes\DataProvider('finalFailures')]
    public function aFinalOutcomeIsNotRetryable(WebhookResponse|Throwable $answer, Throwable $failure): void
    {
        $result = self::channel(new ScriptedSender($answer))->send(new InvoicePaid(), self::acme());

        self::assertEquals(ChannelResult::failed('webhook', $failure, false), $result);
    }

    #[Test]
    public function aLastAttemptThatFailsIsDeadLetteredAndFinal(): void
    {
        $dispatcher = new Dispatcher(new ScriptedSender(new WebhookResponse(500)), new RetrySchedule([]), new FixedClock(new DateTimeImmutable(self::NOW)));

        $result = new WebhookChannel($dispatcher)->send(new InvoicePaid(), self::acme());

        self::assertEquals(ChannelResult::failed('webhook', DeliveryFailedException::status(500), false), $result);
    }

    #[Test]
    #[Group('fail-closed')]
    public function aMessageThatBreaksARuleIsAFinalFailure(): void
    {
        $sender = new ScriptedSender(new WebhookResponse(204));

        $result = self::channel($sender)->send(new BrokenContent(), self::acme());

        self::assertSame([ChannelStatus::Failed, false], [$result->status, $result->retryable]);
        self::assertInstanceOf(InvalidMessageException::class, $result->failure);
        self::assertSame([], $sender->requests);
    }

    #[Test]
    public function theNameFollowsTheChannelRule(): void
    {
        $dispatcher = new Dispatcher(new ScriptedSender(new WebhookResponse(204)));

        self::assertSame('webhook', new WebhookChannel($dispatcher)->name());
        self::assertSame('partner-hooks', new WebhookChannel($dispatcher, 'partner-hooks')->name());

        $this->expectExceptionObject(InvalidChannelNameException::malformed('web hook'));

        new WebhookChannel($dispatcher, 'web hook');
    }

    private static function channel(ScriptedSender $sender): WebhookChannel
    {
        return new WebhookChannel(new Dispatcher($sender, new RetrySchedule(jitterPercent: 0), new FixedClock(new DateTimeImmutable(self::NOW))));
    }

    private static function acme(): Recipient
    {
        return Recipient::of('customer:7')->withRoute('webhook', new Endpoint(EndpointUrl::parse('https://hooks.acme.example/in'), Secret::generate()));
    }
}
