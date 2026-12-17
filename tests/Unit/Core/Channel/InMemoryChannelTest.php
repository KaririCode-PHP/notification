<?php

declare(strict_types=1);

namespace KaririCode\Notification\Tests\Unit\Core\Channel;

use KaririCode\Notification\Core\Channel\InMemoryChannel;
use KaririCode\Notification\Core\Result\ChannelResult;
use KaririCode\Notification\Exception\InvalidNotificationException;
use KaririCode\Notification\Recipient;
use KaririCode\Notification\Tests\Support\PlainNotice;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

#[CoversClass(InMemoryChannel::class)]
final class InMemoryChannelTest extends TestCase
{
    #[Test]
    public function keepsWhatItIsGivenAndSendsIt(): void
    {
        $channel = new InMemoryChannel('push');
        $notice = new PlainNotice(['push']);
        $ana = Recipient::of('user:42');
        $bia = Recipient::of('user:43');

        self::assertEquals(ChannelResult::sent('push'), $channel->send($notice, $ana));
        $channel->send($notice, $bia);

        self::assertSame('push', $channel->name());
        self::assertSame([['notification' => $notice, 'recipient' => $ana], ['notification' => $notice, 'recipient' => $bia]], $channel->sent);
    }

    #[Test]
    public function theNameFollowsTheChannelRule(): void
    {
        $this->expectExceptionObject(InvalidNotificationException::invalidChannelName());

        new InMemoryChannel('');
    }
}
