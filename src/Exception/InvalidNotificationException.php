<?php

declare(strict_types=1);

namespace KaririCode\Notification\Exception;

// ── Exception: InvalidNotificationException ──────────────────────────
// A notification, a recipient or a retry that breaks a rule (codes 4200–4204).
// ─────────────────────────────────────────────────────────────────────

/**
 * A notification, a recipient or a retry that breaks a rule: the
 * recipient's id, a channel name, the notification's type, the list of
 * channels it asks for or the attempt of a retry has the wrong form. Thrown before any channel is tried, so nothing
 * was sent and a corrected value succeeds.
 *
 * Implemented by the final failures InvalidChannelListException (NT_4203),
 * InvalidChannelNameException (NT_4201), InvalidNotificationTypeException
 * (NT_4202), InvalidRecipientIdException (NT_4200), InvalidRetryException
 * (NT_4204). Since 3.0.0 it is an
 * interface: each failure is its own final class (ADR-006), and a catch of
 * this name keeps working.
 *
 * Preconditions: implemented only by the final exceptions of this
 * namespace.
 *
 * Thread-safety: an interface.
 *
 * Side effects: none.
 *
 * Example:
 *
 * ```php
 * use KaririCode\Notification\Core\Channel\InMemoryChannel;
 * use KaririCode\Notification\Exception\InvalidNotificationException;
 * use KaririCode\Notification\Exception\NotificationCode;
 * use KaririCode\Notification\Notification;
 * use KaririCode\Notification\Notifier;
 * use KaririCode\Notification\Recipient;
 *
 * $invoicePaid = new class implements Notification {
 *     public function type(): string
 *     {
 *         return 'invoice paid';
 *     }
 *
 *     public function channels(Recipient $recipient): array
 *     {
 *         return ['email'];
 *     }
 * };
 * $notifier = new Notifier([new InMemoryChannel('email')]);
 * $ana = Recipient::of('user:42');
 *
 * try {
 *     $notifier->notify($ana, $invoicePaid);
 * } catch (InvalidNotificationException $e) {
 *     $refused = $e;
 * }
 *
 * assert(isset($refused));
 * assert($refused->errorCode === NotificationCode::InvalidType);
 * ```
 *
 * References: KaririCode Specification 4.8.1 §8.4; ADR-005, ADR-006.
 *
 * @see https://github.com/KaririCode-PHP/exception
 *
 * @api
 */
interface InvalidNotificationException extends NotificationException {}
