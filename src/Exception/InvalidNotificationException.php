<?php

declare(strict_types=1);

namespace KaririCode\Notification\Exception;

// ── Exception: InvalidNotificationException ──────────────────────────
// A notification or a recipient that breaks a rule (codes 4200–4203).
// ─────────────────────────────────────────────────────────────────────

/**
 * A notification or a recipient that breaks a rule: the recipient's id, a
 * channel name, the notification's type or the list of channels it asks
 * for has the wrong form. Thrown before any channel is tried, so nothing
 * was sent and a corrected value succeeds.
 *
 * Implemented by the final failures InvalidChannelListException (NT_4203),
 * InvalidChannelNameException (NT_4201), InvalidNotificationTypeException
 * (NT_4202), InvalidRecipientIdException (NT_4200). Since 3.0.0 it is an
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
 *     try { $notifier->notify($recipient, $notification); } catch (InvalidNotificationException $e) { $log->error($e->getMessage()); }
 *
 * References: KaririCode Specification 4.8.1 §8.4; ADR-005, ADR-006.
 *
 * @see https://github.com/KaririCode-PHP/exception
 *
 * @api
 */
interface InvalidNotificationException extends NotificationException {}
