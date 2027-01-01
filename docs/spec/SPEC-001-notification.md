# SPEC-001 — kariricode/notification 3.1.0

**Status:** Accepted
**Date:** 2026-12-18 (2.0.0: 2026-12-16)
**Specification:** KaririCode Specification 4.11.0, ARFA 1.3 level 1

The normative behaviour of the package. "MUST" and "MUST NOT" are used as in
RFC 2119; each rule names the test class that checks it.

## 1. Scope

The package sends one notification to one recipient over channels, with
preferences and three strategies, and returns a result per channel. It ships
an email channel over kariricode/email, a webhook channel over
kariricode/webhook and an in-memory channel. It does not queue, schedule,
render templates or speak to SMS or push providers (ADR-004).

## 2. Types

| Type | Tier | Role |
|---|---|---|
| `Notification` | `@api` | what is said: a type and the channels to try |
| `Recipient` | `@api` | who it is for: an id and a route per channel |
| `Notifier` | `@api` | sends a notification to a recipient over its channels |
| `Strategy` | `@api` | All, FirstSuccess, AtMostOne |
| `Preferences` | `@api` | whether a recipient accepts a notification on a channel |
| `AllowAll` | `@api` | the preferences that accept everything |
| `Core\Channel\Channel` | `@api` | one way to reach a recipient |
| `Core\Channel\CountsAttempts` | `@api` | a channel whose next attempt depends on how many were made |
| `Core\Channel\EmailChannel` | `@api` | the channel over a kariricode/email transport |
| `Core\Channel\ToEmail` | `@api` | the email content of a notification |
| `Core\Channel\WebhookChannel` | `@api` | the channel over a kariricode/webhook dispatcher |
| `Core\Channel\ToWebhook` | `@api` | the webhook content of a notification |
| `Core\Channel\InMemoryChannel` | `@api` | keeps what it gets, for tests |
| `Core\Result\NotificationResult` | `@api` | one result per channel asked for |
| `Core\Result\ChannelResult` | `@api` | the result of one channel |
| `Core\Result\ChannelStatus` | `@api` | Sent, Skipped, Failed |
| `Core\Result\SkipReason` | `@api` | NotSupported, NoRoute, OptedOut, NotNeeded, MayDuplicate |
| `Core\Result\Retry` | `@api` | what is still to be tried: channels, strategy, attempt, time |
| `Exception\NotificationCode` | `@api` | the codes 4200–4299 |
| `Exception\NotificationException` | `@api` | the marker every exception implements |
| `Exception\InvalidNotificationException`, `Exception\NotificationConfigurationException` | `@api` | the interfaces of codes 4200–4204 and 4220–4222 (§6) |
| eight exceptions in `Exception\` | `@api` | one final class per code (§6) |

Every class is final; every class but `InMemoryChannel` and the
exceptions is readonly (SpecConformanceTest).

## 3. Notifications and recipients

3.1. A recipient's id MUST be 1 to 256 bytes of UTF-8 without control
characters (RecipientTest).

3.2. A channel name MUST be 1 to 32 characters: a lowercase letter, then
lowercase letters, digits, `_` and `-`; it applies to routes, to the
channels' names and to the lists notifications give (RecipientTest,
NotifierTest, EmailChannelTest, WebhookChannelTest).

3.3. `withRoute()` MUST return a new recipient whose route under the name
replaces any earlier one; `route()` MUST return null for a name without a
route (RecipientTest).

## 4. The notifier

4.1. A notifier MUST have at least one channel and MUST NOT have two with
one name (NotifierTest).

4.2. Before any channel is tried, the type MUST be 1 to 128 characters of
dot-separated segments of `[A-Za-z0-9_-]`, and the list of channels MUST
hold distinct, valid names of channels the notifier has (NotifierTest).

4.3. Channels MUST be tried in the order of the list; a channel the list
does not name MUST NOT be tried (NotifierTest).

4.4. With `FirstSuccess`, every channel after the first `Sent` MUST be
`Skipped` as `NotNeeded`, without asking the preferences (NotifierTest).

With `AtMostOne` the same MUST hold, and every channel after a `Failed` one
that is unconfirmed MUST be `Skipped` as `MayDuplicate`, without asking the
preferences (NotifierTest).

4.5. Otherwise the preferences MUST be asked before each channel, and a
refusal MUST give `Skipped` as `OptedOut` without trying the channel
(NotifierTest).

4.6. An exception of the preferences MUST NOT be read as an answer: nothing is
sent on that channel. What the content methods, the preferences or a channel
throw leaves the notifier unchanged, or, with `$defectsAreResults`, MUST give a
final `Failed` for that channel, unconfirmed when the channel threw it, and the
later channels MUST still be tried (NotifierTest).

4.7. `retry()` MUST try the channels of the `Retry` by its strategy, with the
checks of 4.2 and the preferences of 4.5, and MUST give a channel that
implements `CountsAttempts` the number of the attempt (NotifierTest,
WebhookChannelTest).

## 5. Channels and results

5.1. A channel MUST give `Skipped` as `NotSupported` for a notification
without its content interface, and as `NoRoute` for a recipient without a
route of its type under its name (EmailChannelTest, WebhookChannelTest).

5.2. `EmailChannel` MUST give `Sent` with the transport's `SentMessage`;
`Failed` for a `MailException`, retryable when the exception's family is
Runtime, DeadlineExceeded or ResourceExhausted; for a
`DeliveryUncertainException`, final and unconfirmed (EmailChannelTest).

5.3. `WebhookChannel` MUST make one attempt through the dispatcher and give
`Sent` with the `DeliveryResult` for `Delivered`; `Failed`, retryable with
the dispatcher's `retryAt`, for `Retry` and `Throttled`; `Failed`, final,
for `EndpointGone`, `DeadLettered` and a message that breaks a rule, which
MUST NOT be sent. The failure is unconfirmed after a lost connection, a
timeout, an answer that cannot be read, and the statuses 502 and 504
(WebhookChannelTest).

5.4. A final failure MUST NOT carry a `retryAt` (ResultsTest).

5.5. `delivered()` MUST be true when one channel is `Sent`; `failures()`
and `retryable()` MUST keep the order of the channels (ResultsTest).

5.6. `NotificationResult::retry()` MUST be null when no failure is retryable or
when a channel ended the notification by its strategy; otherwise it MUST name
the retryable channels in order, the strategy, the next attempt, and the latest
`retryAt` of those channels (ResultsTest).

## 6. Errors

Codes 4200–4299, prefix NT; the layout of the block is in ADR-005
(CodeBlockRegistryTest).

6.1. Each code MUST have its own final class on the kariricode/exception
base of its family, with a private constructor that fixes the code, built
only by named constructors, one per rule, that take no text from their
callers (ADR-006; NamedConstructorsTest, ExceptionShapeTest).

| Code | Exception | Interface | Family |
|---|---|---|---|
| 4200 | `InvalidRecipientIdException` | `InvalidNotificationException` | Validation |
| 4201 | `InvalidChannelNameException` | `InvalidNotificationException` | Configuration |
| 4202 | `InvalidNotificationTypeException` | `InvalidNotificationException` | Configuration |
| 4203 | `InvalidChannelListException` | `InvalidNotificationException` | Configuration |
| 4204 | `InvalidRetryException` | `InvalidNotificationException` | Configuration |
| 4220 | `NoChannelsException` | `NotificationConfigurationException` | Configuration |
| 4221 | `DuplicateChannelException` | `NotificationConfigurationException` | Configuration |
| 4222 | `UnknownChannelException` | `NotificationConfigurationException` | Configuration |

6.2. A message MUST state the rule; it MAY name the channel or the type at
fault, quoted, and MUST NOT carry a recipient's id or a route
(NamedConstructorsTest).

## 7. Conformance

`SpecConformanceTest` checks over `src/`: strict types and one type per
file, the tiers, that no `@api` signature exposes an `@internal` type,
final and readonly classes, names, no zero-argument getters, setters,
serializers or magic methods, no static or public writable state, typed
constants, named arguments in every call of three or more (§30),
exceptions on their family bases built by named constructors, no `@` or
debug calls, the five docblock criteria, the ADR and SPEC
references, the ADR sections, the runtime dependencies and the imports.
