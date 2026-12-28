<?php

declare(strict_types=1);

namespace KaririCode\Notification\Exception;

// ── Exception: NotificationConfigurationException ────────────────────
// A notifier set up wrong (codes 4220–4222).
// ─────────────────────────────────────────────────────────────────────

/**
 * A notifier set up wrong: no channel, two channels with one name, or a
 * notification that asks for a channel the notifier does not have.
 *
 * Implemented by the final failures DuplicateChannelException (NT_4221),
 * NoChannelsException (NT_4220), UnknownChannelException (NT_4222). Since
 * 3.0.0 it is an interface: each failure is its own final class (ADR-006),
 * and a catch of this name keeps working.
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
 * use KaririCode\Notification\Exception\NotificationCode;
 * use KaririCode\Notification\Exception\NotificationConfigurationException;
 * use KaririCode\Notification\Notifier;
 *
 * try {
 *     new Notifier([]);
 * } catch (NotificationConfigurationException $e) {
 *     $refused = $e;
 * }
 *
 * assert(isset($refused));
 * assert($refused->errorCode === NotificationCode::NoChannels);
 * ```
 *
 * References: KaririCode Specification 4.8.1 §8.4; ADR-005, ADR-006.
 *
 * @see https://github.com/KaririCode-PHP/exception
 *
 * @api
 */
interface NotificationConfigurationException extends NotificationException {}
