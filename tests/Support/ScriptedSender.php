<?php

declare(strict_types=1);

namespace KaririCode\Notification\Tests\Support;

use KaririCode\Webhook\Core\Delivery\Sender;
use KaririCode\Webhook\Core\Delivery\WebhookRequest;
use KaririCode\Webhook\Core\Delivery\WebhookResponse;
use Override;
use Throwable;

/** A webhook sender that answers every request the same way, and keeps the requests. */
final class ScriptedSender implements Sender
{
    /** @var list<WebhookRequest> */
    public array $requests = [];

    public function __construct(private readonly WebhookResponse|Throwable $answer) {}

    #[Override]
    public function send(WebhookRequest $request): WebhookResponse
    {
        $this->requests[] = $request;

        if ($this->answer instanceof Throwable) {
            throw $this->answer;
        }

        return $this->answer;
    }
}
