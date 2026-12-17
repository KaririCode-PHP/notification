<?php

declare(strict_types=1);

namespace KaririCode\Notification\Core\Result;

/**
 * Why a channel was not tried:
 *
 *     NotSupported  the notification has no content for the channel: it
 *                   does not implement the channel's interface
 *     NoRoute       the recipient has no route the channel can read
 *     OptedOut      the preferences refuse this notification on this channel
 *     NotNeeded     with Strategy::FirstSuccess, an earlier channel sent
 *
 * Preconditions: none.
 *
 * Thread-safety: an enum case is immutable.
 *
 * Side effects: none.
 *
 * Example:
 *
 *     $result->channels[1]->skipReason;   // SkipReason::NoRoute, when the recipient has no webhook endpoint
 *
 * References: ADR-002; ADR-003.
 *
 * @see https://github.com/KaririCode-PHP/notification/blob/main/docs/adr/ADR-003-results-not-exceptions.md
 *
 * @api
 */
enum SkipReason: string
{
    case NotSupported = 'not_supported';
    case NoRoute = 'no_route';
    case OptedOut = 'opted_out';
    case NotNeeded = 'not_needed';
}
