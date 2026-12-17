# Changelog

All notable changes to this package are documented here. The format follows
[Keep a Changelog](https://keepachangelog.com/en/1.1.0/), and the package
follows [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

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

[1.0.1]: https://github.com/KaririCode-PHP/notification/releases/tag/v1.0.1
[1.0.0]: https://github.com/KaririCode-PHP/notification/releases/tag/v1.0.0
