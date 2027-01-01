# ADR-005 — Exceptions and the NT Code Block

**Status:** Accepted
**Date:** 2026-12-16

## Context

kariricode/exception gives every package family bases, whose type says
whether a retry can help, and a registry of code blocks, CODE-BLOCKS.md,
where each package claims a block and a prefix before its first coded
release (registry rule 3). Delivery failures of this package are results
(ADR-003), so its exceptions are the mistakes of a caller: a notification,
a recipient or a notifier that breaks a rule. Specification E-047 keeps
personal data out of messages, and a recipient's id may be an email
address or a name.

## Decision

- The package throws codes of block 4200–4299 under the prefix NT, which
  kariricode/exception 2.1.4 registers for it. `NotificationCode` is the
  code table, laid out by area:

  | Range | Area |
  |---|---|
  | 4200–4219 | a notification and a recipient: the recipient's id, a channel name, the type, the list of channels, the attempt of a retry |
  | 4220–4239 | the notifier's channels: none, two with one name, a channel it does not have |

- Two exceptions, final, built only through named constructors, each
  implementing the marker `NotificationException`:

  | Exception | Family | Codes |
  |---|---|---|
  | `InvalidNotificationException` | Validation | 4200–4204 |
  | `NotificationConfigurationException` | Configuration | 4220–4222 |

- Messages name the rule, and the channel when one is at fault; they never
  hold a recipient's id or a route.

## Consequences

- A notification that asks for a channel by mistake fails before anything
  is sent, with a code a test can check.
- The failures of the channels keep their own codes, MAIL and WH, in the
  results.
- `CodeBlockRegistryTest` checks the block and the prefix against the
  registry installed with kariricode/exception, and that every code sits
  in a range of the table above.

## Alternatives Considered

- **Wrap the failures of the channels in exceptions of this package.**
  Rejected: their codes and families already say what happened and
  whether to retry; a wrapper would hide them.

## References

- kariricode/exception CODE-BLOCKS.md:
  https://github.com/KaririCode-PHP/exception/blob/main/CODE-BLOCKS.md
- KaririCode Specification 4.6.0, E-047.

## Amendment — 3.0.0 (2026-12-18)

ADR-006 gives each code its own final class: the two exceptions of this
record become interfaces of the same names, and 4201 to 4203 become
Configuration failures. The block, its layout and the rule that keeps a
recipient's id out of messages stay as this record decided.
