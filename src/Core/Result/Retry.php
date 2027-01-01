<?php

declare(strict_types=1);

namespace KaririCode\Notification\Core\Result;

use DateTimeImmutable;
use KaririCode\Notification\Exception\InvalidRetryException;
use KaririCode\Notification\Strategy;

/**
 * What is still to be tried of a notification: the channels, in order, the
 * strategy, the number of the attempt, and the earliest time that suits all
 * of them, null when no channel names one. NotificationResult::retry()
 * builds it and Notifier::retry() takes it. It holds plain values only, so a
 * job of a queue can carry it.
 *
 * Preconditions: an attempt of 1 or more, 2 for the first retry. The channels
 * are checked by the notifier that tries them.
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
 * use KaririCode\Notification\Strategy;
 *
 * $result = new NotificationResult('login.code', 'user:42', [
 *     ChannelResult::failed('push', new RuntimeException('Gone'), retryable: false),
 *     ChannelResult::failed('sms', new RuntimeException('Busy'), retryable: true),
 * ], Strategy::FirstSuccess);
 * $retry = $result->retry();
 *
 * assert($retry?->channels === ['sms'] && $retry->attempt === 2 && $retry->at === null);
 * assert($retry->strategy === Strategy::FirstSuccess);
 * ```
 *
 * References: ADR-003.
 *
 * @see https://github.com/KaririCode-PHP/notification/blob/main/docs/adr/ADR-003-results-not-exceptions.md
 *
 * @api
 */
final readonly class Retry
{
    /**
     * @param list<string> $channels the names of the channels to try, in order
     * @param int $attempt the number of the attempt, from 1
     * @param DateTimeImmutable|null $at when to make it, when a channel knows
     *
     * @throws InvalidRetryException when the attempt is below 1
     */
    public function __construct(
        public array $channels,
        public Strategy $strategy = Strategy::All,
        public int $attempt = 2,
        public ?DateTimeImmutable $at = null,
    ) {
        if ($attempt < 1) {
            throw InvalidRetryException::attemptBelowOne();
        }
    }
}
