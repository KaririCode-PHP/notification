<?php

declare(strict_types=1);

namespace KaririCode\Notification\Core\Channel;

use KaririCode\Email\Address;
use KaririCode\Email\Core\Transport\Transport;
use KaririCode\Email\Exception\DeliveryUncertainException;
use KaririCode\Email\Exception\MailException;
use KaririCode\Exception\Category;
use KaririCode\Notification\Core\Result\ChannelResult;
use KaririCode\Notification\Core\Result\SkipReason;
use KaririCode\Notification\Exception\InvalidNotificationException;
use KaririCode\Notification\Notification;
use KaririCode\Notification\Recipient;
use Override;

/**
 * Sends notifications by email through a transport of kariricode/email: the
 * notification builds the message (ToEmail) for the Address the recipient's
 * route gives. The server's acceptance is Sent, with the SentMessage as the
 * receipt; a failure is Failed, and another attempt can help when it is a
 * transient one (Runtime, DeadlineExceeded or ResourceExhausted), but not
 * when the server took the data without confirming it, which a second
 * attempt could deliver twice.
 *
 * Preconditions: the name, "email" by default, follows the channel rule.
 *
 * Thread-safety: as the transport.
 *
 * Side effects: sends through the transport.
 *
 * Example:
 *
 *     $email = new EmailChannel(new SmtpTransport(SmtpSettings::submission('smtp.example.com', $credentials)));
 *     $email->send($invoicePaid, $ana);   // ChannelResult: sent, with the SentMessage
 *
 * References: kariricode/email ADR-004 (outcomes); kariricode/exception
 * Category; ADR-003.
 *
 * @see https://github.com/KaririCode-PHP/email
 *
 * @api
 */
final readonly class EmailChannel implements Channel
{
    private const array TRANSIENT = [Category::Runtime, Category::DeadlineExceeded, Category::ResourceExhausted];

    /** @throws InvalidNotificationException when the name breaks the channel rule */
    public function __construct(private Transport $transport, private string $name = 'email')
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
        if (!$notification instanceof ToEmail) {
            return ChannelResult::skipped($this->name, SkipReason::NotSupported);
        }

        $to = $recipient->route($this->name);

        if (!$to instanceof Address) {
            return ChannelResult::skipped($this->name, SkipReason::NoRoute);
        }

        try {
            return ChannelResult::sent($this->name, $this->transport->send($notification->toEmail($recipient, $to)));
        } catch (MailException $e) {
            return ChannelResult::failed(channel: $this->name, failure: $e, retryable: !$e instanceof DeliveryUncertainException && in_array(Category::of($e), self::TRANSIENT, true));
        }
    }
}
