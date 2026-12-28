<?php

declare(strict_types=1);

namespace KaririCode\Notification\Core\Result;

use DateTimeImmutable;
use Throwable;

/**
 * What happened on one channel: its name, the status, and, by status, the
 * receipt of the channel (the email's SentMessage, the webhook's
 * DeliveryResult), the reason it was skipped, or the failure with whether
 * another attempt can help and, when the channel knows, when to make it.
 *
 * Preconditions: built through the named constructors, one per status.
 *
 * Thread-safety: immutable; the receipt and the failure are the channel's
 * objects.
 *
 * Side effects: none.
 *
 * Example:
 *
 * ```php
 * use KaririCode\Notification\Core\Result\ChannelResult;
 * use KaririCode\Notification\Core\Result\ChannelStatus;
 *
 * $retryAt = new DateTimeImmutable('2026-03-01T12:05:00Z');
 * $failure = new RuntimeException('503 from the recipient');
 * $result = ChannelResult::failed('webhook', $failure, retryable: true, retryAt: $retryAt);
 *
 * assert($result->status === ChannelStatus::Failed);
 * assert($result->retryable && $result->retryAt === $retryAt);
 * ```
 *
 * References: ADR-003.
 *
 * @see https://github.com/KaririCode-PHP/notification/blob/main/docs/adr/ADR-003-results-not-exceptions.md
 *
 * @api
 */
final readonly class ChannelResult
{
    /**
     * @param string $channel the channel's name
     * @param object|null $receipt what the channel returned when it sent
     * @param Throwable|null $failure why the channel did not send
     * @param bool $retryable whether another attempt can help, for a failure
     * @param DateTimeImmutable|null $retryAt when to try again, when the channel knows
     */
    private function __construct(
        public string $channel,
        public ChannelStatus $status,
        public ?SkipReason $skipReason,
        public ?object $receipt,
        public ?Throwable $failure,
        public bool $retryable,
        public ?DateTimeImmutable $retryAt,
    ) {}

    public static function sent(string $channel, ?object $receipt = null): self
    {
        return new self(channel: $channel, status: ChannelStatus::Sent, skipReason: null, receipt: $receipt, failure: null, retryable: false, retryAt: null);
    }

    public static function skipped(string $channel, SkipReason $reason): self
    {
        return new self(channel: $channel, status: ChannelStatus::Skipped, skipReason: $reason, receipt: null, failure: null, retryable: false, retryAt: null);
    }

    public static function failed(string $channel, Throwable $failure, bool $retryable, ?DateTimeImmutable $retryAt = null): self
    {
        return new self(channel: $channel, status: ChannelStatus::Failed, skipReason: null, receipt: null, failure: $failure, retryable: $retryable, retryAt: $retryable ? $retryAt : null);
    }
}
