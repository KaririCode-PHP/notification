<?php

declare(strict_types=1);

namespace KaririCode\Notification\Exception;

use KaririCode\Exception\CodeBlock;
use KaririCode\Exception\ErrorCode;
use Override;

/**
 * The error codes of kariricode/notification, block 4200–4299 under the
 * prefix NT in the registry of kariricode/exception. A code names one rule,
 * so a log or a test reads it without parsing the message.
 *
 *     4200–4219  a notification and a recipient: the recipient's id, a
 *                channel name, the notification's type, its channel list,
 *                the attempt of a retry
 *     4220–4239  the notifier's channels: none, two with one name, a
 *                channel the notifier does not have
 *
 * Preconditions: codes are stable API (registry rule 4): a retired code is
 * never reused.
 *
 * Thread-safety: an enum case is immutable.
 *
 * Side effects: none.
 *
 * Example:
 *
 * ```php
 * use KaririCode\Notification\Exception\NotificationCode;
 *
 * assert(NotificationCode::UnknownChannel->value === 4222);
 * assert(NotificationCode::prefix() === 'NT');
 * ```
 *
 * References: kariricode/exception CODE-BLOCKS.md (4200–4299, NT); ADR-005.
 *
 * @see https://github.com/KaririCode-PHP/exception/blob/main/CODE-BLOCKS.md
 *
 * @api
 */
enum NotificationCode: int implements ErrorCode
{
    case InvalidRecipientId = 4200;
    case InvalidChannelName = 4201;
    case InvalidType = 4202;
    case InvalidChannelList = 4203;
    case InvalidRetry = 4204;
    case NoChannels = 4220;
    case DuplicateChannel = 4221;
    case UnknownChannel = 4222;

    #[Override]
    public static function prefix(): string
    {
        return 'NT';
    }

    #[Override]
    public static function block(): CodeBlock
    {
        return new CodeBlock(4200, 4299);
    }
}
