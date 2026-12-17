# Changelog

All notable changes to this package are documented here. The format follows
[Keep a Changelog](https://keepachangelog.com/en/1.1.0/), and the package
follows [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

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

[2.0.0]: https://github.com/KaririCode-PHP/notification/compare/v1.0.1...v2.0.0
[1.0.1]: https://github.com/KaririCode-PHP/notification/releases/tag/v1.0.1
[1.0.0]: https://github.com/KaririCode-PHP/notification/releases/tag/v1.0.0
