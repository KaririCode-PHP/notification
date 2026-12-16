<?php

declare(strict_types=1);

namespace KaririCode\Notification;

use KaririCode\Notification\Channel\Channel;
use KaririCode\Notification\Exception\InvalidNotificationException;
use KaririCode\Notification\Exception\NotificationConfigurationException;
use KaririCode\Notification\Result\ChannelResult;
use KaririCode\Notification\Result\ChannelStatus;
use KaririCode\Notification\Result\NotificationResult;
use KaririCode\Notification\Result\SkipReason;

/**
 * Sends a notification to a recipient over the channels it asks for, in its
 * order: each channel is asked the recipient's preferences first, then sent
 * to, and every channel ends with a result. With Strategy::All every channel
 * is tried; with Strategy::FirstSuccess the channels after the first that
 * sends are skipped as not needed. A failed delivery is a result; only a
 * mistake in the notification or the setup throws.
 *
 * The notifier sends now and keeps no state: an application that sends in
 * the background puts notify() in a job of its queue, and tries again the
 * channels whose result is retryable.
 *
 * Preconditions: at least one channel, with distinct names.
 *
 * Thread-safety: as its channels and preferences.
 *
 * Side effects: the channels'.
 *
 * Example:
 *
 *     $notifier = new Notifier([new EmailChannel($transport), new WebhookChannel(new Dispatcher())], $preferences);
 *     $result = $notifier->notify($ana, new InvoicePaid($invoice));
 *     $result->delivered();   // true when a channel sent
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
     *
     * @throws NotificationConfigurationException when there is no channel, or two share a name
     * @throws InvalidNotificationException when a channel's name breaks the rule
     */
    public function __construct(array $channels, private Preferences $preferences = new AllowAll())
    {
        $byName = [];

        foreach ($channels as $channel) {
            $name = $channel->name();

            if (preg_match(Recipient::CHANNEL_NAME, $name) !== 1) {
                throw InvalidNotificationException::invalidChannelName();
            }

            if (isset($byName[$name])) {
                throw NotificationConfigurationException::duplicateChannel($name);
            }

            $byName[$name] = $channel;
        }

        if ($byName === []) {
            throw NotificationConfigurationException::noChannels();
        }

        $this->channels = $byName;
    }

    /**
     * @throws InvalidNotificationException when the type or the list of channels breaks a rule
     * @throws NotificationConfigurationException when the notification asks for a channel the notifier lacks
     */
    public function notify(Recipient $recipient, Notification $notification, Strategy $strategy = Strategy::All): NotificationResult
    {
        $type = $notification->type();

        if (preg_match(self::TYPE, $type) !== 1) {
            throw InvalidNotificationException::invalidType();
        }

        $results = [];
        $sent = false;

        foreach ($this->names($notification->channels($recipient)) as $name) {
            $result = $sent && $strategy === Strategy::FirstSuccess
                ? ChannelResult::skipped($name, SkipReason::NotNeeded)
                : $this->attempt($name, $recipient, $notification);
            $sent = $sent || $result->status === ChannelStatus::Sent;
            $results[] = $result;
        }

        return new NotificationResult($type, $recipient->id, $results);
    }

    private function attempt(string $name, Recipient $recipient, Notification $notification): ChannelResult
    {
        if (!$this->preferences->allows($recipient, $notification, $name)) {
            return ChannelResult::skipped($name, SkipReason::OptedOut);
        }

        return $this->channels[$name]->send($notification, $recipient);
    }

    /**
     * The names a notification asks for, checked.
     *
     * @param list<string> $names
     *
     * @return list<string>
     *
     * @throws InvalidNotificationException|NotificationConfigurationException
     */
    private function names(array $names): array
    {
        $seen = [];

        foreach ($names as $name) {
            if (preg_match(Recipient::CHANNEL_NAME, $name) !== 1) {
                throw InvalidNotificationException::invalidChannelList('each must be a channel name');
            }

            if (isset($seen[$name])) {
                throw InvalidNotificationException::invalidChannelList('a channel may appear once');
            }

            if (!isset($this->channels[$name])) {
                throw NotificationConfigurationException::unknownChannel($name);
            }

            $seen[$name] = true;
        }

        return array_keys($seen);
    }
}
