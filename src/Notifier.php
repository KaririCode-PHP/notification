<?php

declare(strict_types=1);

namespace KaririCode\Notification;

use KaririCode\Notification\Core\Channel\Channel;
use KaririCode\Notification\Core\Channel\CountsAttempts;
use KaririCode\Notification\Core\Result\ChannelResult;
use KaririCode\Notification\Core\Result\ChannelStatus;
use KaririCode\Notification\Core\Result\NotificationResult;
use KaririCode\Notification\Core\Result\Retry;
use KaririCode\Notification\Core\Result\SkipReason;
use KaririCode\Notification\Exception\DuplicateChannelException;
use KaririCode\Notification\Exception\InvalidChannelListException;
use KaririCode\Notification\Exception\InvalidChannelNameException;
use KaririCode\Notification\Exception\InvalidNotificationTypeException;
use KaririCode\Notification\Exception\NoChannelsException;
use KaririCode\Notification\Exception\UnknownChannelException;
use Throwable;

/**
 * Sends a notification to a recipient over the channels it asks for, in its
 * order: each channel is asked the recipient's preferences first, then sent
 * to, and every channel ends with a result. With Strategy::All every channel
 * is tried; the other strategies skip the channels after the one that
 * settles the notification. A failed delivery by email or webhook is a
 * result; a mistake in the notification or the setup throws before any
 * channel is tried.
 *
 * The notifier sends now and keeps no state: an application that sends in
 * the background puts notify() in a job of its queue. What is still to be
 * tried is NotificationResult::retry(), which the next job gives to retry().
 *
 * What the content methods, the preferences or a channel of the application
 * throw leaves the notifier and loses the results of the channels already
 * sent. With $defectsAreResults it becomes a final failure of that channel,
 * and the others are still tried.
 *
 * Preconditions: at least one channel, with distinct names.
 *
 * Thread-safety: as its channels and preferences.
 *
 * Side effects: the channels', which usually send over the network, and
 * the preferences', which may read a store.
 *
 * Example:
 *
 * ```php
 * use KaririCode\Email\Address;
 * use KaririCode\Email\Core\Transport\InMemoryTransport;
 * use KaririCode\Email\Email;
 * use KaririCode\Notification\Core\Channel\EmailChannel;
 * use KaririCode\Notification\Core\Channel\ToEmail;
 * use KaririCode\Notification\Notification;
 * use KaririCode\Notification\Notifier;
 * use KaririCode\Notification\Recipient;
 *
 * final class InvoicePaid implements Notification, ToEmail
 * {
 *     public function type(): string
 *     {
 *         return 'invoice.paid';
 *     }
 *
 *     public function channels(Recipient $recipient): array
 *     {
 *         return ['email'];
 *     }
 *
 *     public function toEmail(Recipient $recipient, Address $to): Email
 *     {
 *         return new Email(new Address('billing@example.com'), 'Invoice 1042 is paid')
 *             ->withTo($to)
 *             ->withText('Thank you. Invoice 1042 is paid.');
 *     }
 * }
 * $ana = Recipient::of('user:42')->withRoute('email', new Address('ana@example.net'));
 *
 * $notifier = new Notifier([new EmailChannel(new InMemoryTransport())]);
 * $result = $notifier->notify($ana, new InvoicePaid());
 *
 * assert($result->delivered());
 * assert($result->recipient === 'user:42');
 * ```
 *
 * References: ADR-002; ADR-003.
 *
 * @see https://github.com/KaririCode-PHP/notification/blob/main/docs/adr/ADR-002-the-notifier.md
 *
 * @api
 */
final readonly class Notifier
{
    private const string TYPE = '/\A(?=.{1,128}\z)[A-Za-z0-9_-]+(?:\.[A-Za-z0-9_-]+)*\z/';

    /** @var non-empty-array<string, Channel> */
    private array $channels;

    /**
     * @param list<Channel> $channels the channels, each under its own name
     * @param bool $defectsAreResults whether an exception of the application's own code is a failure of its channel, not of the call
     *
     * @throws NoChannelsException when there is no channel
     * @throws DuplicateChannelException when two channels share a name
     * @throws InvalidChannelNameException when a channel's name breaks the rule
     */
    public function __construct(array $channels, private Preferences $preferences = new AllowAll(), private bool $defectsAreResults = false)
    {
        $byName = [];

        foreach ($channels as $channel) {
            $name = $channel->name();

            if (preg_match(Recipient::CHANNEL_NAME, $name) !== 1) {
                throw InvalidChannelNameException::malformed($name);
            }

            if (isset($byName[$name])) {
                throw DuplicateChannelException::named($name);
            }

            $byName[$name] = $channel;
        }

        if ($byName === []) {
            throw NoChannelsException::forNotifier();
        }

        $this->channels = $byName;
    }

    /**
     * @throws InvalidNotificationTypeException when the type breaks its rule
     * @throws InvalidChannelListException when the list of channels breaks a rule
     * @throws UnknownChannelException when the notification asks for a channel the notifier lacks
     */
    public function notify(Recipient $recipient, Notification $notification, Strategy $strategy = Strategy::All): NotificationResult
    {
        $type = self::typeOf($notification);

        return $this->round(type: $type, recipient: $recipient, notification: $notification, round: new Retry(channels: $notification->channels($recipient), strategy: $strategy, attempt: 1));
    }

    /**
     * Tries again what an earlier result left open: the channels, the strategy and the attempt of
     * NotificationResult::retry(). The preferences are asked again, and a channel that counts its attempts, such as
     * the webhook's, follows its schedule.
     *
     * @throws InvalidNotificationTypeException when the type breaks its rule
     * @throws InvalidChannelListException when the list of channels breaks a rule
     * @throws UnknownChannelException when it names a channel the notifier lacks
     */
    public function retry(Recipient $recipient, Notification $notification, Retry $retry): NotificationResult
    {
        return $this->round(type: self::typeOf($notification), recipient: $recipient, notification: $notification, round: $retry);
    }

    /** @throws InvalidNotificationTypeException */
    private static function typeOf(Notification $notification): string
    {
        $type = $notification->type();

        return preg_match(self::TYPE, $type) === 1 ? $type : throw InvalidNotificationTypeException::malformed($type);
    }

    /** @throws InvalidChannelListException|UnknownChannelException */
    private function round(string $type, Recipient $recipient, Notification $notification, Retry $round): NotificationResult
    {
        $results = [];
        $last = null;

        foreach ($this->select($round->channels) as $name => $channel) {
            if ($last !== null && $round->strategy->endsWith($last)) {
                $results[] = ChannelResult::skipped($name, $last->status === ChannelStatus::Sent ? SkipReason::NotNeeded : SkipReason::MayDuplicate);

                continue;
            }

            $last = $this->attempt(channel: $channel, recipient: $recipient, notification: $notification, attempt: $round->attempt);
            $results[] = $last;
        }

        return new NotificationResult(type: $type, recipient: $recipient->id, channels: $results, strategy: $round->strategy, attempt: $round->attempt);
    }

    private function attempt(Channel $channel, Recipient $recipient, Notification $notification, int $attempt): ChannelResult
    {
        $name = $channel->name();

        try {
            if (!$this->preferences->allows(recipient: $recipient, notification: $notification, channel: $name)) {
                return ChannelResult::skipped($name, SkipReason::OptedOut);
            }
        } catch (Throwable $e) {
            return $this->defect($e, ChannelResult::failed(channel: $name, failure: $e, retryable: false));
        }

        try {
            return $channel instanceof CountsAttempts
                ? $channel->attempt(notification: $notification, recipient: $recipient, attempt: $attempt)
                : $channel->send($notification, $recipient);
        } catch (Throwable $e) {
            // Nobody knows how far it came, so the message may be on its way
            return $this->defect($e, ChannelResult::unconfirmed(channel: $name, failure: $e, retryable: false));
        }
    }

    private function defect(Throwable $e, ChannelResult $result): ChannelResult
    {
        return $this->defectsAreResults ? $result : throw $e;
    }

    /**
     * The channels a notification asks for, by name, in its order.
     *
     * @param list<string> $names
     *
     * @return array<string, Channel>
     *
     * @throws InvalidChannelListException|UnknownChannelException
     */
    private function select(array $names): array
    {
        $selected = [];

        foreach ($names as $name) {
            if (preg_match(Recipient::CHANNEL_NAME, $name) !== 1) {
                throw InvalidChannelListException::notAChannelName($name);
            }

            if (isset($selected[$name])) {
                throw InvalidChannelListException::channelTwice($name);
            }

            $selected[$name] = $this->channels[$name] ?? throw UnknownChannelException::named($name);
        }

        return $selected;
    }
}
