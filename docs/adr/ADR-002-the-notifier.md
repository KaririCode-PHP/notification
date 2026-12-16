# ADR-002 — The Notifier

**Status:** Accepted
**Date:** 2026-12-16

## Context

Sending one notification is a loop over channels with three questions on
each: does the recipient accept this notification here, does the channel
have what it needs, and is the channel still needed. Some notifications go
everywhere (an invoice to the finance team and to the ERP); some must
arrive once, by the first way that works (a login code: push, else SMS,
else email). The 2025 design added an async manager with promises,
scheduling, batching, events and metrics; ARFA level 1 asks for none of
them, and each ties the package to a runtime.

## Decision

- `Notifier` holds the channels by name, built from a list; a notifier
  without a channel, two channels with one name, or a channel whose name
  breaks the rule is a mistake of the setup (NT_4220, NT_4221, NT_4201).
- `notify(recipient, notification, strategy)` checks the type and the
  list of channels first: distinct names the notifier has (NT_4202,
  NT_4203, NT_4222), so nothing is sent for a notification that names a
  channel by mistake. An empty list is allowed and gives an empty result.
- Then, for each channel in the order asked: with `Strategy::FirstSuccess`
  and a channel already sent, it is skipped as `NotNeeded` without asking
  anything; otherwise `Preferences::allows()` is asked, and a refusal skips
  it as `OptedOut`; otherwise the channel sends. `Strategy::All`, the
  default, tries every channel.
- `Preferences` is an interface over the application's data; `AllowAll`,
  the default, accepts everything.
- `notify()` sends now, in the caller's process, and keeps no state; it
  returns one result per channel (ADR-003).

## Consequences

- A queue job of the application wraps `notify()` to send in the
  background, and retries the channels whose result is retryable; the
  package works with any queue, or none.
- An opted-out channel does not count as sent, so `FirstSuccess` moves on
  to the next one.
- A broadcast is a loop of the application over its recipients, which
  keeps the result of each one.

## Alternatives Considered

- **Async by default, with promises** (the 2025 design). Rejected: it
  needs an event loop or a queue in every application, for a call that
  is short when the channels are.
- **Strategy on the notification.** Rejected for 1.0.0: the caller knows
  the context of a send (a retry may want one channel); the notification
  still decides the order.
- **Built-in scheduling and batching.** Rejected: a queue does both.

## References

- ARFA 1.3, P2 (Reactive Flow) at level 2.
- ADR-001 and ADR-003 of this package.
