<?php

declare(strict_types=1);

namespace KaririCode\Notification\Core\Channel;

use KaririCode\Notification\Core\Result\ChannelResult;
use KaririCode\Notification\Core\Result\SkipReason;
use KaririCode\Notification\Exception\InvalidChannelNameException;
use KaririCode\Notification\Notification;
use KaririCode\Notification\Recipient;
use KaririCode\Webhook\Core\Delivery\Dispatcher;
use KaririCode\Webhook\Core\Delivery\Endpoint;
use KaririCode\Webhook\Exception\WebhookException;
use Override;

/**
 * Sends notifications to the recipient's system as Standard Webhooks
 * through a dispatcher of kariricode/webhook: the notification builds the
 * message (ToWebhook) and the recipient's route is the Endpoint, URL and
 * secrets. The first attempt is made here; Delivered is Sent, with the
 * DeliveryResult as the receipt, Retry and Throttled are retryable failures
 * with the time of the next attempt, and EndpointGone and DeadLettered are
 * final ones.
 *
 * Preconditions: the name, "webhook" by default, follows the channel rule.
 *
 * Thread-safety: as the dispatcher.
 *
 * Side effects: sends through the dispatcher.
 *
 * Example:
 *
 * ```php
 * use KaririCode\Notification\Core\Channel\ToWebhook;
 * use KaririCode\Notification\Core\Channel\WebhookChannel;
 * use KaririCode\Notification\Core\Result\ChannelStatus;
 * use KaririCode\Notification\Notification;
 * use KaririCode\Notification\Recipient;
 * use KaririCode\Webhook\Core\Delivery\Dispatcher;
 * use KaririCode\Webhook\Core\Delivery\Endpoint;
 * use KaririCode\Webhook\Core\Delivery\EndpointUrl;
 * use KaririCode\Webhook\Core\Delivery\Sender;
 * use KaririCode\Webhook\Core\Delivery\WebhookRequest;
 * use KaririCode\Webhook\Core\Delivery\WebhookResponse;
 * use KaririCode\Webhook\Secret;
 * use KaririCode\Webhook\WebhookMessage;
 *
 * final class InvoicePaid implements Notification, ToWebhook
 * {
 *     public function type(): string
 *     {
 *         return 'invoice.paid';
 *     }
 *
 *     public function channels(Recipient $recipient): array
 *     {
 *         return ['webhook'];
 *     }
 *
 *     public function toWebhook(Recipient $recipient): WebhookMessage
 *     {
 *         $paidAt = new DateTimeImmutable('2026-03-01T12:00:00Z');
 *
 *         return WebhookMessage::create('invoice.paid', ['invoice' => 1042], $paidAt, 'evt_1042');
 *     }
 * }
 * // answers in place of the recipient's server; new Dispatcher() sends over HTTPS
 * $sender = new class implements Sender {
 *     public function send(WebhookRequest $request): WebhookResponse
 *     {
 *         return new WebhookResponse(200);
 *     }
 * };
 * $endpoint = new Endpoint(EndpointUrl::parse('https://hooks.example.net/in'), Secret::generate());
 * $acme = Recipient::of('account:7')->withRoute('webhook', $endpoint);
 *
 * $channel = new WebhookChannel(new Dispatcher($sender));
 * $result = $channel->send(new InvoicePaid(), $acme);
 *
 * assert($result->status === ChannelStatus::Sent);
 * assert($result->receipt->status === 200);
 * ```
 *
 * References: kariricode/webhook ADR-005 (outcomes); ADR-003.
 *
 * @see https://github.com/KaririCode-PHP/webhook
 *
 * @api
 */
final readonly class WebhookChannel implements Channel
{
    /** @throws InvalidChannelNameException when the name breaks the channel rule */
    public function __construct(private Dispatcher $dispatcher, private string $name = 'webhook')
    {
        if (preg_match(Recipient::CHANNEL_NAME, $name) !== 1) {
            throw InvalidChannelNameException::malformed($name);
        }
    }

    #[Override]
    public function name(): string
    {
        return $this->name;
    }

    #[Override]
    public function send(Notification $notification, Recipient $recipient): ChannelResult
    {
        if (!$notification instanceof ToWebhook) {
            return ChannelResult::skipped($this->name, SkipReason::NotSupported);
        }

        $endpoint = $recipient->route($this->name);

        if (!$endpoint instanceof Endpoint) {
            return ChannelResult::skipped($this->name, SkipReason::NoRoute);
        }

        try {
            $message = $notification->toWebhook($recipient);
        } catch (WebhookException $e) {
            return ChannelResult::failed(channel: $this->name, failure: $e, retryable: false);
        }

        $delivery = $this->dispatcher->deliver($message, $endpoint);

        return $delivery->failure === null
            ? ChannelResult::sent($this->name, $delivery)
            : ChannelResult::failed(channel: $this->name, failure: $delivery->failure, retryable: !$delivery->outcome->isFinal(), retryAt: $delivery->retryAt);
    }
}
