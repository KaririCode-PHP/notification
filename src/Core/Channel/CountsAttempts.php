<?php

declare(strict_types=1);

namespace KaririCode\Notification\Core\Channel;

use KaririCode\Notification\Core\Result\ChannelResult;
use KaririCode\Notification\Notification;
use KaririCode\Notification\Recipient;

/**
 * A channel whose next attempt depends on how many were made, such as the
 * webhook's, which waits longer after each failure and gives up after the
 * last one. The notifier gives it the number; send() is the first attempt.
 *
 * Preconditions: as Channel; the attempt is 1 or more.
 *
 * Thread-safety: an implementation states its own.
 *
 * Side effects: an implementation delivers, usually over the network.
 *
 * Example:
 *
 * ```php
 * use KaririCode\Notification\Core\Channel\CountsAttempts;
 * use KaririCode\Notification\Core\Result\ChannelResult;
 * use KaririCode\Notification\Core\Result\Retry;
 * use KaririCode\Notification\Notification;
 * use KaririCode\Notification\Notifier;
 * use KaririCode\Notification\Recipient;
 *
 * $codeSent = new class implements Notification {
 *     public function type(): string
 *     {
 *         return 'login.code';
 *     }
 *
 *     public function channels(Recipient $recipient): array
 *     {
 *         return ['sms'];
 *     }
 * };
 *
 * $sms = new class implements CountsAttempts {
 *     public function name(): string
 *     {
 *         return 'sms';
 *     }
 *
 *     public function send(Notification $notification, Recipient $recipient): ChannelResult
 *     {
 *         return $this->attempt($notification, $recipient, attempt: 1);
 *     }
 *
 *     public function attempt(Notification $notification, Recipient $recipient, int $attempt): ChannelResult
 *     {
 *         return ChannelResult::failed('sms', new RuntimeException('Busy'), retryable: $attempt < 3);
 *     }
 * };
 * $notifier = new Notifier([$sms]);
 *
 * assert($notifier->notify(Recipient::of('user:42'), $codeSent)->retry()?->attempt === 2);
 * assert($notifier->retry(Recipient::of('user:42'), $codeSent, new Retry(['sms'], attempt: 3))->retry() === null);
 * ```
 *
 * References: ADR-003.
 *
 * @see https://github.com/KaririCode-PHP/notification/blob/main/docs/adr/ADR-003-results-not-exceptions.md
 *
 * @api
 */
interface CountsAttempts extends Channel
{
    /** @param int $attempt the number of this attempt, from 1 */
    public function attempt(Notification $notification, Recipient $recipient, int $attempt): ChannelResult;
}
