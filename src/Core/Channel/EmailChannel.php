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
use KaririCode\Notification\Exception\InvalidChannelNameException;
use KaririCode\Notification\Notification;
use KaririCode\Notification\Recipient;
use Override;

/**
 * Sends notifications by email through a transport of kariricode/email: the
 * notification builds the message (ToEmail) for the Address the recipient's
 * route gives. The server's acceptance is Sent, with the SentMessage as the
 * receipt; a failure is Failed, and another attempt can help when it is a
 * transient one (Runtime, DeadlineExceeded or ResourceExhausted). When the
 * server took the data without confirming it, the failure is unconfirmed and
 * final: a second attempt could deliver the email twice.
 *
 * Preconditions: the name, "email" by default, follows the channel rule.
 *
 * Thread-safety: as the transport.
 *
 * Side effects: sends through the transport.
 *
 * Example:
 *
 * ```php
 * use KaririCode\Email\Address;
 * use KaririCode\Email\Core\Transport\InMemoryTransport;
 * use KaririCode\Email\Email;
 * use KaririCode\Notification\Core\Channel\EmailChannel;
 * use KaririCode\Notification\Core\Channel\ToEmail;
 * use KaririCode\Notification\Core\Result\ChannelStatus;
 * use KaririCode\Notification\Notification;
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
 * $transport = new InMemoryTransport();   // in production, an SmtpTransport
 * $result = new EmailChannel($transport)->send(new InvoicePaid(), $ana);
 *
 * assert($result->status === ChannelStatus::Sent);
 * assert($transport->emails[0]->subject === 'Invoice 1042 is paid');
 * ```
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

    /** @throws InvalidChannelNameException when the name breaks the channel rule */
    public function __construct(private Transport $transport, private string $name = 'email')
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
        if (!$notification instanceof ToEmail) {
            return ChannelResult::skipped($this->name, SkipReason::NotSupported);
        }

        $to = $recipient->route($this->name);

        if (!$to instanceof Address) {
            return ChannelResult::skipped($this->name, SkipReason::NoRoute);
        }

        try {
            return ChannelResult::sent($this->name, $this->transport->send($notification->toEmail($recipient, $to)));
        } catch (DeliveryUncertainException $e) {
            return ChannelResult::unconfirmed(channel: $this->name, failure: $e, retryable: false);
        } catch (MailException $e) {
            return ChannelResult::failed(channel: $this->name, failure: $e, retryable: in_array(Category::of($e), self::TRANSIENT, true));
        }
    }
}
