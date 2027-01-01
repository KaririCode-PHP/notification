# ADR-003 — Results, Not Exceptions

**Status:** Accepted
**Date:** 2026-12-16

## Context

A notification over three channels can succeed on one, be skipped on
another and fail on the third. An exception can say only one of those
things, and stops the loop. The application needs all three: whether the
recipient was reached, which channels to try again, and when. The two
packages under the channels already decide this for their own failures:
kariricode/email by the family of its exceptions, kariricode/webhook by the
outcome of a delivery.

## Decision

- `Channel::send()` returns a `ChannelResult` and throws only for a defect
  of its own. A result is `Sent` with the channel's receipt, `Skipped` with
  a `SkipReason` (`NotSupported`, `NoRoute`, `OptedOut`, `NotNeeded`), or
  `Failed` with the failure, whether another attempt can help, and when,
  if the channel knows.
- `NotificationResult` holds one result per channel asked for, in order,
  with `delivered()`, `failures()` and `retryable()`.
- `EmailChannel`: the server's acceptance is `Sent`, with the
  `SentMessage`. A `MailException` is `Failed`; it is retryable when its
  family is Runtime, DeadlineExceeded or ResourceExhausted (a deferred
  reply, no connection, a timeout), except `DeliveryUncertainException`:
  the server took the data without confirming it, and another attempt
  could deliver the message twice. A rejection, refused credentials or a
  message that breaks a rule are final.
- `WebhookChannel`: the first attempt goes through the dispatcher.
  `Delivered` is `Sent`, with the `DeliveryResult`; `Retry` and
  `Throttled` are retryable, with the dispatcher's `retryAt`;
  `EndpointGone` and `DeadLettered` are final. A message that breaks a rule
  of the webhook package is a final failure, and nothing is sent.
- `InMemoryChannel` keeps what it gets and reports `Sent`, for tests.

## Amendment — 3.2.0 (2027-01-01): what is left to try, and what nobody confirmed

- A `NotificationResult` keeps its strategy and its attempt, and `retry()` names what
  is still to be tried: nothing once a channel ended the notification by its strategy.
  `retryable()` stays as it was: it lists every failure that another attempt can help.
  A `Retry` names one time for all its channels, the latest one, so none is tried
  before it may be.
- A `Failed` result is `unconfirmed` when the message may have arrived: an email that
  the server took without confirming it, and a webhook whose answer was lost (a lost
  connection, a timeout, an answer that cannot be read) or came from a gateway that
  got none (502, 504). Any other status is an answer of the endpoint itself.
- `WebhookChannel` implements `CountsAttempts`, and the notifier gives it the number of
  the attempt, so a retry follows the schedule of the dispatcher to its end. Before,
  every `notify()` made the first attempt, and a later one had to go through the
  dispatcher, which does not ask the preferences.

## Consequences

- One failing channel never hides the others.
- The application retries per channel: an email again through the
  notifier with only that channel, a webhook through the webhook
  dispatcher with the next attempt number, so the message's id stays and
  the receiver can drop a copy.
- The receipt and the failure are the channel's own objects, so nothing is
  lost in a translation; the result's fields say what to do without
  reading them.

## Alternatives Considered

- **Throw on the first failure.** Rejected: the remaining channels would
  not be tried, and the caller could not tell which were.
- **An aggregate exception after the loop.** Rejected: a partial success
  is not an error, and callers would have to catch to read it.
- **Retry inside the channels.** Rejected: the dispatcher of
  kariricode/webhook already returns the time of the next attempt, and
  sleeping in a request is the application's worst place to wait.

## References

- kariricode/email ADR-004 (outcomes and failover):
  https://github.com/KaririCode-PHP/email
- kariricode/webhook ADR-005 (outcomes and the retry schedule):
  https://github.com/KaririCode-PHP/webhook
- kariricode/exception, `Category` and the families.
