<?php

declare(strict_types=1);

namespace KaririCode\Notification;

use KaririCode\Notification\Exception\InvalidChannelNameException;
use KaririCode\Notification\Exception\InvalidRecipientIdException;

/**
 * Who a notification is for, and where each channel reaches them: an id,
 * such as user:42, and one route per channel name, such as an email
 * Address for "email" and a webhook Endpoint for "webhook". A channel reads
 * the route under its own name and skips a recipient without one.
 *
 * Preconditions: the id is 1 to 256 bytes of UTF-8 without control
 * characters; a channel name is 1 to 32 characters, a lowercase letter, then
 * lowercase letters, digits, underscores and hyphens. A route is whatever
 * object its channel reads.
 *
 * Thread-safety: immutable; withRoute() returns a new recipient.
 *
 * Side effects: none.
 *
 * Example:
 *
 *     $ana = Recipient::of('user:42')
 *         ->withRoute('email', new Address('ana@example.net', 'Ana Souza'))
 *         ->withRoute('webhook', new Endpoint(EndpointUrl::parse('https://hooks.example.net/in'), $secret));
 *     $ana->route('email');   // the Address
 *     $ana->route('sms');     // null
 *
 * References: ADR-001.
 *
 * @see https://github.com/KaririCode-PHP/notification/blob/main/docs/adr/ADR-001-notifications-recipients-and-routes.md
 *
 * @api
 */
final readonly class Recipient
{
    /** A channel name: a lowercase letter, then up to 31 lowercase letters, digits, underscores and hyphens. */
    public const string CHANNEL_NAME = '/\A[a-z][a-z0-9_-]{0,31}\z/';

    /**
     * @param string $id who the recipient is to the application
     * @param array<string, object> $routes channel name => route
     */
    private function __construct(public string $id, public array $routes) {}

    /** @throws InvalidRecipientIdException when the id breaks its rule */
    public static function of(string $id): self
    {
        if ($id === '' || strlen($id) > 256 || preg_match('/\A[^\p{Cc}]*\z/u', $id) !== 1) {
            throw InvalidRecipientIdException::malformed();
        }

        return new self($id, []);
    }

    /**
     * The recipient with a route for a channel, replacing any route it had for it.
     *
     * @throws InvalidChannelNameException when the channel name breaks its rule
     */
    public function withRoute(string $channel, object $route): self
    {
        if (preg_match(self::CHANNEL_NAME, $channel) !== 1) {
            throw InvalidChannelNameException::malformed($channel);
        }

        return new self($this->id, [...$this->routes, $channel => $route]);
    }

    /** The route for a channel, or null when the recipient has none. */
    public function route(string $channel): ?object
    {
        return $this->routes[$channel] ?? null;
    }
}
