<?php

declare(strict_types=1);

namespace KaririCode\Notification\Core\Channel;

use KaririCode\Email\Address;
use KaririCode\Email\Email;
use KaririCode\Email\Exception\MailException;
use KaririCode\Notification\Recipient;

/**
 * The email content of a notification: implemented by a notification that
 * can go by email, which builds the message for the recipient and the
 * address the recipient's route gives, sender and subject included.
 * EmailChannel skips a notification that does not implement it.
 *
 * Preconditions: the email has the address as a recipient.
 *
 * Thread-safety: an implementation states its own.
 *
 * Side effects: none expected; rendering a template is the implementation's.
 *
 * Example:
 *
 * ```php
 * use KaririCode\Email\Address;
 * use KaririCode\Email\Email;
 * use KaririCode\Notification\Core\Channel\ToEmail;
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
 *
 * $to = new Address('ana@example.net');
 * $email = new InvoicePaid()->toEmail(Recipient::of('user:42'), $to);
 *
 * assert($email->subject === 'Invoice 1042 is paid');
 * ```
 *
 * References: kariricode/email; ADR-001.
 *
 * @see https://github.com/KaririCode-PHP/email
 *
 * @api
 */
interface ToEmail
{
    /** @throws MailException when the message breaks a rule of the email package */
    public function toEmail(Recipient $recipient, Address $to): Email;
}
