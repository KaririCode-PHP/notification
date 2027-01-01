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

## Amendment — 3.2.0 (2027-01-01): a third strategy, retries, and defects as results

- `Strategy::AtMostOne` stops at the first channel that sent or may have sent. The
  rest is skipped as `MayDuplicate`, a reason of its own, because nobody can say that
  they are not needed. It is for a notice where a second copy is worse than none.
- `Notifier::retry()` takes the `Retry` of a result and tries what is left of it with
  the same strategy. A job of a queue can repeat it until `retry()` of the result is
  null. The preferences are asked again each time: the recipient may have opted out.
- What the application's own code throws still leaves the notifier by default: it is a
  defect, and a result would hide it from who does not look. With
  `$defectsAreResults` it is the final failure of its channel, so the results of the
  channels already sent are kept and the later ones are tried. An option of the
  notifier covers the preferences too, which a channel that wraps another one could
  not. When a channel threw, the failure is unconfirmed: nobody knows how far it came.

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
