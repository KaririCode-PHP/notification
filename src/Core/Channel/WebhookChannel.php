<?php

declare(strict_types=1);

namespace KaririCode\Notification\Core\Channel;

use KaririCode\Notification\Core\Result\ChannelResult;
use KaririCode\Notification\Core\Result\SkipReason;
use KaririCode\Notification\Exception\InvalidNotificationException;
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
 *     $webhook = new WebhookChannel(new Dispatcher());
 *     $result = $webhook->send($invoicePaid, $acme);
 *     $result->retryAt;   // when to call the dispatcher again, if it failed
 *
 * References: kariricode/webhook ADR-005 (outcomes); ADR-003.
 *
 * @see https://github.com/KaririCode-PHP/webhook
 *
 * @api
 */
final readonly class WebhookChannel implements Channel
{
    /** @throws InvalidNotificationException when the name breaks the channel rule */
    public function __construct(private Dispatcher $dispatcher, private string $name = 'webhook')
    {
        if (preg_match(Recipient::CHANNEL_NAME, $name) !== 1) {
            throw InvalidNotificationException::invalidChannelName();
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
