# ADR-006 — One Final Class per Failure

**Status:** Accepted (amends ADR-005)
**Date:** 2026-12-18

## Context

KaririCode Specification 4.8.1 §8.4 (errata E-073 to E-076) settles the
shape of a failure: each failure a component raises is a final class on
the base of its family; its private constructor fixes the code; each
public static named constructor states one rule and takes no text from its
caller. The family follows who can fix the failure: `Validation` is input
the request's caller can correct, `Configuration` a setting or a call the
calling code got wrong (E-075, E-076).

Notification 2.0.0 kept two classes for seven codes (ADR-005).
`InvalidNotificationException` carried 4200–4203 as Validation failures and
took the rule of a list of channels as text (`invalidChannelList($rule)`);
`NotificationConfigurationException` carried 4220–4222. Yet a channel's
name, a notification's type and the list of channels a notification asks
for are written in the application's code: no caller of a request can
correct them, and an edge that answered 422 would blame the wrong party.

## Decision

- **One final class per code.** `InvalidRecipientIdException` (4200),
  `InvalidChannelNameException` (4201), `InvalidNotificationTypeException`
  (4202), `InvalidChannelListException` (4203), `NoChannelsException`
  (4220), `DuplicateChannelException` (4221) and `UnknownChannelException`
  (4222), each with a private constructor that fixes its code.
- **No text from callers.** The two rules of a list of channels are
  `InvalidChannelListException::notAChannelName()` and `channelTwice()`.
  The channel or the type at fault is typed data (`$channel`, `$type`) and
  is named in the message, quoted: it is an identifier the application's
  code defines. A recipient's id stays out of both, since it may be
  personal data (E-047).
- **Families by who fixes the failure.** A recipient's id is data the
  application holds about a person, and stays a Validation failure. A
  channel's name, a notification's type and its list of channels are
  Configuration failures, as are the notifier's channels.
- **Interfaces keep the 2.x names.** `InvalidNotificationException` (4200
  to 4203) and `NotificationConfigurationException` (4220 to 4222) become
  interfaces that extend `NotificationException`, so a `catch` of them
  keeps working.

## Consequences

- A handler reads the class and its data, or catches an interface as
  before; each rule has one wording, written once in its class.
- A major release: the named constructors change, and an edge that maps
  families to statuses answers 500, not 422, for 4201 to 4203.
  The README's "Upgrading from 2.x" maps every 2.x named constructor.

## Alternatives Considered

- **Keep the two classes.** Rejected: §8.4 gives each code its class, and
  `invalidChannelList()` took its rule as text.
- **Keep 4201 to 4203 as Validation failures.** Rejected: no request's
  caller can correct a name or a type written in code (E-076).

## References

- KaririCode Specification 4.8.1 §8.4; errata E-047, E-073 to E-076.
- ADR-005.
