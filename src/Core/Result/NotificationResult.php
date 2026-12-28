<?php

declare(strict_types=1);

namespace KaririCode\Notification\Core\Result;

/**
 * What became of one notification to one recipient: the type, the
 * recipient's id, and one result per channel the notification asked for, in
 * the order it asked.
 *
 * Preconditions: built by the notifier, or by a test.
 *
 * Thread-safety: immutable.
 *
 * Side effects: none.
 *
 * Example:
 *
 * ```php
 * use KaririCode\Notification\Core\Result\ChannelResult;
 * use KaririCode\Notification\Core\Result\NotificationResult;
 *
 * $result = new NotificationResult('invoice.paid', 'user:42', [
 *     ChannelResult::sent('email'),
 *     ChannelResult::failed('webhook', new RuntimeException('Timeout'), retryable: true),
 * ]);
 *
 * assert($result->delivered());
 * assert($result->retryable()[0]->channel === 'webhook');
 * ```
 *
 * References: ADR-003.
 *
 * @see https://github.com/KaririCode-PHP/notification/blob/main/docs/adr/ADR-003-results-not-exceptions.md
 *
 * @api
 */
final readonly class NotificationResult
{
    /**
     * @param string $type the notification's type
     * @param string $recipient the recipient's id
     * @param list<ChannelResult> $channels one result per channel, in the order asked
     */
    public function __construct(public string $type, public string $recipient, public array $channels) {}

    /** Whether a channel sent the notification. */
    public function delivered(): bool
    {
        foreach ($this->channels as $channel) {
            if ($channel->status === ChannelStatus::Sent) {
                return true;
            }
        }

        return false;
    }

    /**
     * The channels that failed.
     *
     * @return list<ChannelResult>
     */
    public function failures(): array
    {
        return array_values(array_filter($this->channels, static fn(ChannelResult $channel): bool => $channel->status === ChannelStatus::Failed));
    }

    /**
     * The channels that failed in a way another attempt can help, also when another channel sent: after
     * Strategy::FirstSuccess, ask delivered() before trying them again.
     *
     * @return list<ChannelResult>
     */
    public function retryable(): array
    {
        return array_values(array_filter($this->channels, static fn(ChannelResult $channel): bool => $channel->retryable));
    }
}
