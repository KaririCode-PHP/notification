<?php

declare(strict_types=1);

namespace KaririCode\Notification\Core\Result;

use KaririCode\Notification\Strategy;

/**
 * What became of one notification to one recipient: the type, the
 * recipient's id, one result per channel the notification asked for, in the
 * order it asked, and the strategy and the attempt they came from. retry()
 * says what is still to be tried.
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
 * assert($result->retry()?->channels === ['webhook'] && $result->retry()->attempt === 2);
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
     * @param Strategy $strategy the strategy the channels were tried with
     * @param int $attempt the attempt the results are of, from 1
     */
    public function __construct(
        public string $type,
        public string $recipient,
        public array $channels,
        public Strategy $strategy = Strategy::All,
        public int $attempt = 1,
    ) {}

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
     * The channels that failed in a way another attempt can help, also when another channel sent and the strategy
     * needs no more: retry() says which ones to try again.
     *
     * @return list<ChannelResult>
     */
    public function retryable(): array
    {
        return array_values(array_filter($this->channels, static fn(ChannelResult $channel): bool => $channel->retryable));
    }

    /**
     * What to try again, null when nothing is left: the retryable channels, unless one of the channels ended the
     * notification by its strategy. It is to be made when every one of them may be tried.
     */
    public function retry(): ?Retry
    {
        $names = [];
        $at = null;

        foreach ($this->channels as $channel) {
            if ($this->strategy->endsWith($channel)) {
                return null;
            }

            if ($channel->retryable) {
                $names[] = $channel->channel;
                $at = max($at, $channel->retryAt);
            }
        }

        return $names === [] ? null : new Retry(channels: $names, strategy: $this->strategy, attempt: $this->attempt + 1, at: $at);
    }
}
