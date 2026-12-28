# Changelog

All notable changes to this package are documented here. The format follows
[Keep a Changelog](https://keepachangelog.com/en/1.1.0/), and the package
follows [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [Unreleased]

### Changed

- Adopt signed, attested DevKit 1.14.2 and its first-party cognitive
  complexity check (E-099), retaining the ceiling of 15 and all other
  locked tool packages. CI verifies signed release provenance.
- The tests of refusals are grouped as `fail-closed`, and `composer security`
  runs them.

### Documentation

- The README opens with what the library is for, its use cases and its feature
  families (Specification 4.11.0 §17.2, E-101).

## [3.0.1] — 2026-12-20

### Documentation

- Route private vulnerability reports to security@kariricode.org and clarify the
  support boundaries in `SECURITY.md`. No runtime changes.

## [3.0.0] — 2026-12-18

Conformance with KaririCode Specification 4.8.1: each failure has its own
final class, and the package moves to kariricode/email 3.0 and
kariricode/webhook 3.0. Notifications, recipients, the notifier and the
results behave as before.

### Changed

- **Breaking:** one final class per code (§8.4, E-073, E-074; ADR-006):
  `InvalidRecipientIdException`, `InvalidChannelNameException`,
  `InvalidNotificationTypeException`, `InvalidChannelListException`,
  `NoChannelsException`, `DuplicateChannelException` and
  `UnknownChannelException`, built by named constructors that take no text
  from their callers. `InvalidNotificationException` and
  `NotificationConfigurationException` become interfaces of the same
  names, so a `catch` of them keeps working. The README's "Upgrading from
  2.x" maps every 2.x named constructor.
- **Breaking:** 4201 to 4203 are Configuration failures instead of
  Validation ones (E-076): a channel's name, a notification's type and its
  list of channels are written in the application's code.
- The messages of 4201 to 4203 name the channel or the type at fault,
  quoted, which is also typed data (`$channel`, `$type`).
- **Breaking:** requires kariricode/email ^3.0 and kariricode/webhook
  ^3.0; the failures the channels' results carry are theirs.
- Declares KaririCode Specification 4.8.1; the toolchain is kcode 1.9.0.
- The lock moves to kariricode/contract 2.17.1, kariricode/exception 2.2.1,
  kariricode/email 3.0.0 and kariricode/webhook 3.0.0.

### Added

- `tests/Conformance/ExceptionShapeTest.php` keeps the exceptions to §8.4
  on every run and `TestNamesTest.php` the test names to §19.8;
  `tests/Unit/Exception/NamedConstructorsTest.php` checks the code, the
  family, the message and the data of every named constructor.

## [2.0.0] — 2026-12-17

The folders of `src/` follow the project structure of the KaririCode
Specification (§31). No behaviour changes: the moved classes keep their
names and their code, and only their namespaces change.

### Changed

- **Breaking:** only the roles of §31 stay at the top of `src/`
  (`Contract`, `ValueObject`, `Core`, `Configuration`, `Exception`,
  `Event`, `Integration`, `Provider`, plus `Enum` and `Attribute`); the
  folders of the domain move under `Core/`. Update the imports:

  | 1.x | 2.0 |
  |---|---|
  | `KaririCode\Notification\Channel\` | `KaririCode\Notification\Core\Channel\` |
  | `KaririCode\Notification\Result\` | `KaririCode\Notification\Core\Result\` |

- The tests mirror the new folders.
- Requires kariricode/email ^2.0, which moved its folders the same way.
- Requires kariricode/webhook ^2.0, which moved its folders the same
  way.
- The lock moves to kariricode/contract 2.16.1, kariricode/email 2.0.0,
  kariricode/exception 2.1.12 and kariricode/webhook 2.0.0.

### Added

- `tests/Conformance/ProjectStructureTest.php` keeps the folders of
  `src/` and `tests/` to §31, and `NamedArgumentsTest.php` keeps the calls
  to §30, on every run.

## [1.0.1] — 2026-12-16

### Fixed

- Every method call, static call and `new` with three or more arguments
  names them, as Specification 4.6.0 §30 asks: 9 calls in the notifier, the
  e-mail and webhook channels and the channel result. No behaviour changes.
- `SpecConformanceTest` checks the rule over `src/`, with the PHP parser
  the toolchain installs.

## [1.0.0] — 2026-12-16

First release, rebuilt for KaririCode Specification 4.6.0 from the 2025
design.

### Added

- `Notification`, with its content per channel through `Channel\ToEmail`
  and `Channel\ToWebhook`, and `Recipient`, an id with a route per channel.
- `Notifier`: the channels a notification asks for, in its order, after
  the recipient's `Preferences` (`AllowAll` by default), with
  `Strategy::All` or `Strategy::FirstSuccess`.
- `Result\NotificationResult` and `Result\ChannelResult`: sent with the
  channel's receipt, skipped with its reason, or failed with whether
  another attempt can help and when.
- `Channel\EmailChannel` over a kariricode/email transport,
  `Channel\WebhookChannel` over a kariricode/webhook dispatcher, and
  `Channel\InMemoryChannel` for tests.
- `Exception\NotificationCode` and two exceptions on the family bases of
  kariricode/exception, block 4200–4299 under the prefix NT.

[3.0.0]: https://github.com/KaririCode-PHP/notification/compare/v2.0.0...v3.0.0
[2.0.0]: https://github.com/KaririCode-PHP/notification/compare/v1.0.1...v2.0.0
[1.0.1]: https://github.com/KaririCode-PHP/notification/releases/tag/v1.0.1
[1.0.0]: https://github.com/KaririCode-PHP/notification/releases/tag/v1.0.0
