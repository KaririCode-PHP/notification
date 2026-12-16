# ADR-001 — Notifications, Recipients and Routes

**Status:** Accepted
**Date:** 2026-12-16

## Context

One event of an application reaches people and systems by different
ways: an email to the customer's finance team, a webhook to the
customer's ERP, a push to a phone. Each way needs different content (a
subject and a body, a JSON payload, a short text) and a different address
(a mailbox, an endpoint with its secrets, a device token). The 2025 design
of this package carried one message with a `recipient` string and a
`body` for every channel, and let each channel guess what to do with
them; a channel could then send content written for another, or treat an
email address as a URL.

## Decision

- A `Notification` is an interface the application implements, usually as
  an immutable value built for one event. It names its `type()`, which
  preferences and logs read, and the `channels()` to try for a recipient,
  in order of preference.
- The content for each channel comes from an interface of that channel:
  `ToEmail::toEmail(Recipient, Address): Email` builds a message of
  kariricode/email, `ToWebhook::toWebhook(Recipient): WebhookMessage` a
  message of kariricode/webhook. A notification implements the ones it has
  content for; a channel skips one that does not (`NotSupported`).
- A `Recipient` is an id and one route per channel name. A route is the
  object its channel reads: an `Address`, an `Endpoint`. A channel skips a
  recipient without a route of the right type under its name (`NoRoute`).
- The rules: an id is 1 to 256 bytes of UTF-8 without control characters;
  a channel name is 1 to 32 characters, a lowercase letter, then lowercase
  letters, digits, `_` and `-`; a type is 1 to 128 characters of
  dot-separated segments of letters, digits, `_` and `-`, as webhook types
  are.

## Consequences

- The type system says which notification can go where: a channel never
  receives content it cannot send, and a missing method is a compile-time
  error of the notification's class, not a runtime surprise.
- A recipient may have two routes of one kind under two names: an
  `EmailChannel` named `billing` reads `billing`, the default one `email`.
- A new channel of the application brings its own content interface, as
  `ToEmail` and `ToWebhook` do.

## Alternatives Considered

- **One message for every channel** (the 2025 design). Rejected for the
  reasons above.
- **Content by convention** (`toMail()` found by reflection). Rejected:
  magic the Specification forbids, and nothing an analyser can check.
- **Routes inside the notification.** Rejected: the same notification goes
  to many recipients, and the route is a property of the recipient.

## References

- kariricode/email: https://github.com/KaririCode-PHP/email
- kariricode/webhook: https://github.com/KaririCode-PHP/webhook
- KaririCode Specification 4.6.0 §18 (no magic methods).
