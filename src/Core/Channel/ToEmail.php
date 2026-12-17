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
 *     public function toEmail(Recipient $recipient, Address $to): Email
 *     {
 *         return new Email(new Address('billing@example.com', 'Example Billing'), "Invoice {$this->number} is paid")
 *             ->withTo($to)
 *             ->withText("Thank you. Invoice {$this->number} is paid.");
 *     }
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
