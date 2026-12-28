# KaririCode Notification

[![CI](https://github.com/KaririCode-PHP/notification/actions/workflows/ci.yml/badge.svg)](https://github.com/KaririCode-PHP/notification/actions/workflows/ci.yml)
[![Packagist](https://img.shields.io/packagist/v/kariricode/notification)](https://packagist.org/packages/kariricode/notification)
[![PHP](https://img.shields.io/badge/PHP-%5E8.4-777BB4)](composer.json)
[![License](https://img.shields.io/badge/license-MIT-green)](LICENSE)
[![ARFA](https://img.shields.io/badge/ARFA-1.3%20level%201-blue)](#conformance)
[![ASVS](https://img.shields.io/badge/ASVS-5.0%20level%201-blue)](SECURITY.md)
[![Spec](https://img.shields.io/badge/Spec-4.8.1-blue)](https://github.com/KaririCode-PHP/specification/releases/tag/v4.8.1)

Notifications sent to a recipient over the channels it can be reached on: email and webhooks, with preferences, fallback and an outcome per channel.

An application tells people and systems that something happened: an
invoice was paid, a password changed, a deal was won. The same event goes
by email to a person and by webhook to a customer's system, or by the first
of several ways that works. This package routes one notification to one
recipient over the channels the notification has content for and the
recipient has a route for, asks the recipient's preferences first, and
returns what happened on each channel, so the application knows what to
try again.

## Contents

- [Overview](#overview)
- [Requirements](#requirements)
- [Installation](#installation)
- [Usage](#usage)
- [Notifications and recipients](#notifications-and-recipients)
- [Strategies and preferences](#strategies-and-preferences)
- [Results](#results)
- [Channels](#channels)
- [Limits](#limits)
- [Architecture](#architecture)
- [Ecosystem](#ecosystem)
- [Errors](#errors)
- [Upgrading from 2.x](#upgrading-from-2x)
- [Conformance](#conformance)
- [Compatibility](#compatibility)
- [Development](#development)
- [Documentation](#documentation)
- [Security](#security)
- [Contributing](#contributing)
- [Changelog](#changelog)
- [License](#license)

## Overview

- **Content per channel, by type.** A notification names its type and the
  channels to try, and implements the interface of each channel it has
  content for: `ToEmail` builds a `kariricode/email` message, `ToWebhook` a
  Standard Webhooks message. A channel sends only what was written for it
  ([ADR-001](docs/adr/ADR-001-notifications-recipients-and-routes.md)).
- **Routes on the recipient.** A `Recipient` is an id and one route per
  channel: an email `Address`, a webhook `Endpoint`. A channel without a
  route for the recipient is skipped
  ([ADR-001](docs/adr/ADR-001-notifications-recipients-and-routes.md)).
- **One notifier, two strategies.** `Notifier` tries the channels in the
  order the notification asks for, after the recipient's `Preferences`:
  every channel with `Strategy::All`, or until one sends with
  `Strategy::FirstSuccess` ([ADR-002](docs/adr/ADR-002-the-notifier.md)).
- **A result per channel, not an exception.** Each channel ends sent,
  skipped (and why) or failed (and whether another attempt can help, and
  when). Only a mistake in a notification or the setup throws
  ([ADR-003](docs/adr/ADR-003-results-not-exceptions.md)).
- **Email and webhooks, guarded.** `EmailChannel` sends through any email
  `Transport`, with TLS verified by `kariricode/email`; `WebhookChannel`
  signs and sends through a webhook `Dispatcher`, with the address guard of
  `kariricode/webhook` ([ADR-003](docs/adr/ADR-003-results-not-exceptions.md)).
- **One code per mistake.** Every exception carries a code of the NT block,
  4200–4299, on a family base of kariricode/exception
  ([ADR-005](docs/adr/ADR-005-exceptions-and-the-nt-code-block.md)).

## Requirements

PHP ^8.4, `kariricode/email` ^3.0 and `kariricode/webhook` ^3.0 (the two
channels), and `kariricode/exception` ^2.1.4 (the family bases and the NT
block of codes, which 2.1.4 registers).

## Installation

```bash
composer require kariricode/notification
```

## Usage

A notification with content for email and webhooks, sent to a recipient
who has an address and an endpoint. Here the email goes to an in-memory
transport and the webhook to a sender that answers 204, so the example runs
without a network; an application passes an SMTP transport and the default
dispatcher instead.

```php
use KaririCode\Email\Address;
use KaririCode\Email\Email;
use KaririCode\Email\Core\Transport\InMemoryTransport;
use KaririCode\Notification\Core\Channel\EmailChannel;
use KaririCode\Notification\Core\Channel\ToEmail;
use KaririCode\Notification\Core\Channel\ToWebhook;
use KaririCode\Notification\Core\Channel\WebhookChannel;
use KaririCode\Notification\Notification;
use KaririCode\Notification\Notifier;
use KaririCode\Notification\Recipient;
use KaririCode\Webhook\Core\Delivery\Dispatcher;
use KaririCode\Webhook\Core\Delivery\Endpoint;
use KaririCode\Webhook\Core\Delivery\EndpointUrl;
use KaririCode\Webhook\Core\Delivery\Sender;
use KaririCode\Webhook\Core\Delivery\WebhookRequest;
use KaririCode\Webhook\Core\Delivery\WebhookResponse;
use KaririCode\Webhook\Secret;
use KaririCode\Webhook\WebhookMessage;

$invoicePaid = new class implements Notification, ToEmail, ToWebhook {
    public function type(): string
    {
        return 'invoice.paid';
    }

    public function channels(Recipient $recipient): array
    {
        return ['email', 'webhook'];
    }

    public function toEmail(Recipient $recipient, Address $to): Email
    {
        return new Email(new Address('billing@example.com', 'Example Billing'), 'Invoice 1042 is paid')
            ->withTo($to)
            ->withText('Thank you. Invoice 1042 is paid.');
    }

    public function toWebhook(Recipient $recipient): WebhookMessage
    {
        return WebhookMessage::create('invoice.paid', ['invoice' => 'inv_1042'], new DateTimeImmutable(), 'evt_1042');
    }
};

$acme = Recipient::of('customer:7')
    ->withRoute('email', new Address('finance@acme.example', 'Acme Finance'))
    ->withRoute('webhook', new Endpoint(EndpointUrl::parse('https://hooks.acme.example/in'), Secret::generate()));

$accepting = new class implements Sender {
    public function send(WebhookRequest $request): WebhookResponse
    {
        return new WebhookResponse(204);
    }
};
$notifier = new Notifier([new EmailChannel(new InMemoryTransport()), new WebhookChannel(new Dispatcher($accepting))]);

$result = $notifier->notify($acme, $invoicePaid);

foreach ($result->channels as $channel) {
    echo $channel->channel, ': ', $channel->status->value, "\n";   // email: sent, then webhook: sent
}
var_dump($result->delivered());   // bool(true)
```

## Notifications and recipients

A notification is a class of the application, usually an immutable value
built for one event. It names its type, which preferences and logs read,
and the channels to try for a recipient, in order:

| Method | Returns | Rule |
|---|---|---|
| `type()` | `string`, such as `invoice.paid` | 1 to 128 characters of dot-separated segments of letters, digits, `_` and `-` |
| `channels(Recipient)` | `list<string>`, such as `['email', 'webhook']` | distinct names of channels the notifier has |
| `toEmail(Recipient, Address)` | an `Email`, for `ToEmail` | addressed to the route's address |
| `toWebhook(Recipient)` | a `WebhookMessage`, for `ToWebhook` | an id that stays the same if the event is sent again |

A recipient is `Recipient::of($id)`, with `withRoute($channel, $route)` for
each way to reach it. Channel names are 1 to 32 characters, a lowercase
letter, then lowercase letters, digits, `_` and `-`; a route is the object
its channel reads, and a channel skips a recipient whose route under its
name is missing or of another type.

## Strategies and preferences

`Strategy::All`, the default, tries every channel. `Strategy::FirstSuccess`
tries them in order and skips the rest as `NotNeeded` once one sends: for a
code that must arrive once, by one way. `Preferences` decide, before each
channel, whether the recipient accepts this notification there; a refusal
skips the channel as `OptedOut`. Here push is refused, so SMS carries the
code and email is not needed:

```php
use KaririCode\Notification\Core\Channel\InMemoryChannel;
use KaririCode\Notification\Notification;
use KaririCode\Notification\Notifier;
use KaririCode\Notification\Preferences;
use KaririCode\Notification\Recipient;
use KaririCode\Notification\Strategy;

$loginCode = new class implements Notification {
    public function type(): string
    {
        return 'security.login-code';
    }

    public function channels(Recipient $recipient): array
    {
        return ['push', 'sms', 'email'];
    }
};
$noPush = new class implements Preferences {
    public function allows(Recipient $recipient, Notification $notification, string $channel): bool
    {
        return $channel !== 'push';
    }
};
$notifier = new Notifier([new InMemoryChannel('push'), new InMemoryChannel('sms'), new InMemoryChannel('email')], $noPush);

$result = $notifier->notify(Recipient::of('user:42'), $loginCode, Strategy::FirstSuccess);

foreach ($result->channels as $channel) {
    echo $channel->channel, ': ', $channel->status->value, ' ', $channel->skipReason?->value, "\n";
}
// push: skipped opted_out
// sms: sent
// email: skipped not_needed
```

## Results

`notify()` returns a `NotificationResult`: the type, the recipient's id, and
one `ChannelResult` per channel asked for, in order.

| Status | Set | Meaning |
|---|---|---|
| `Sent` | `receipt`: the email's `SentMessage`, the webhook's `DeliveryResult` | the channel handed the notification on |
| `Skipped` | `skipReason`: `NotSupported`, `NoRoute`, `OptedOut`, `NotNeeded` | the channel was not tried |
| `Failed` | `failure`, `retryable`, and `retryAt` when the channel knows | the channel tried and did not send |

`delivered()` says whether a channel sent, `failures()` lists the failed
channels and `retryable()` the ones another attempt can help. The notifier
keeps no state: an application that sends in the background runs
`notify()` in a job of its queue, and tries the retryable channels again.

```php
// illustrative — a queue job of the application
$result = $notifier->notify($recipient, $notification);

foreach ($result->retryable() as $failed) {
    $queue->later(new RetryChannel($notification, $recipient, $failed->channel), $failed->retryAt ?? $clock->now()->modify('+5 minutes'));
}
```

## Channels

| Channel | Reads | Sent when | Retryable failures |
|---|---|---|---|
| `EmailChannel` | `ToEmail`, an `Address` route | the mail server takes the message | transient ones (Runtime, DeadlineExceeded, ResourceExhausted), never a message the server took without confirming |
| `WebhookChannel` | `ToWebhook`, an `Endpoint` route | the endpoint answers 2xx | `Retry` and `Throttled` outcomes, with the dispatcher's `retryAt` |
| `InMemoryChannel` | nothing | always, keeping what it gets | none: for tests |

A channel of the application, such as SMS or push through a provider,
implements `Channel`: a name, and `send()` returning a result. The names
are the defaults; `new EmailChannel($transport, 'billing')` reads the route
under `billing`, so a recipient can have two addresses for two purposes.

```php
// illustrative — production channels
use KaririCode\Email\Core\Smtp\SmtpCredentials;
use KaririCode\Email\Core\Smtp\SmtpSettings;
use KaririCode\Email\Core\Smtp\SmtpTransport;
use KaririCode\Notification\Core\Channel\EmailChannel;
use KaririCode\Notification\Core\Channel\WebhookChannel;
use KaririCode\Notification\Notifier;
use KaririCode\Webhook\Core\Delivery\Dispatcher;

$notifier = new Notifier([
    new EmailChannel(new SmtpTransport(SmtpSettings::submission('smtp.example.com', SmtpCredentials::password('app@example.com', getenv('SMTP_PASSWORD'))))),
    new WebhookChannel(new Dispatcher()),   // StreamSender: public addresses only, TLS verified, no redirects
]);
```

## Limits

- Two channels ship: email and webhooks. SMS, push, chat and in-app
  channels are the application's, through `Channel`
  ([ADR-004](docs/adr/ADR-004-scope-and-the-compatibility-promise.md)).
- No templates: a notification builds its own content, and may render it
  with a template engine of its choice
  ([ADR-004](docs/adr/ADR-004-scope-and-the-compatibility-promise.md)).
- No queue, scheduling or retries: `notify()` sends now, once per channel,
  and says what to try again
  ([ADR-002](docs/adr/ADR-002-the-notifier.md)).
- No store of preferences: `Preferences` is the application's, over its
  own data ([ADR-002](docs/adr/ADR-002-the-notifier.md)).
- One recipient per call: a broadcast is a loop of the application
  ([ADR-002](docs/adr/ADR-002-the-notifier.md)).
- `WebhookChannel` makes the first attempt; later attempts go through the
  webhook dispatcher, with the message's id kept, so the receiver can drop
  a copy ([ADR-003](docs/adr/ADR-003-results-not-exceptions.md)).

## Architecture

| Path | Files | Role |
|---|---|---|
| `src` | 6 | `Notification`, `Recipient`, `Notifier`, `Strategy`, `Preferences`, `AllowAll` |
| `src/Core/Channel` | 6 | `Channel`, `EmailChannel` with `ToEmail`, `WebhookChannel` with `ToWebhook`, `InMemoryChannel` |
| `src/Core/Result` | 4 | `NotificationResult`, `ChannelResult`, `ChannelStatus`, `SkipReason` |
| `src/Exception` | 11 | `NotificationCode`, `NotificationException`, two interfaces and seven exceptions |
| `tests` | 20 | Unit (the channels against an in-memory transport and a scripted webhook sender), Conformance |

Details: [docs/README.md](docs/README.md). Quality gates and measured
results: [QD-V480](docs/quality/QD-V480-COMPLIANCE.md). Working on the
package: [CONTRIBUTING.md](CONTRIBUTING.md). Security policy:
[SECURITY.md](SECURITY.md).

## Ecosystem

```text
application ── Notifier::notify(recipient, notification, strategy)
                  ├─ Preferences::allows()            per channel, before it is tried
                  ├─ EmailChannel   ─▶ ToEmail   ─▶ kariricode/email Transport   ─▶ mail server
                  ├─ WebhookChannel ─▶ ToWebhook ─▶ kariricode/webhook Dispatcher ─▶ HTTPS endpoint
                  └─ Channel of the application (SMS, push, …)
               ◀─ NotificationResult: one ChannelResult per channel
kariricode/exception ^2.1.4   family bases · NT 4200–4299
```

The package builds on kariricode/email and kariricode/webhook and on
nothing else of KaririCode. A queue that runs notifications in the
background, a template engine that renders their content, and a store of
preferences sit around it.

## Errors

Codes come from block 4200–4299, which CODE-BLOCKS.md of
`kariricode/exception` registers for kariricode/notification under the
prefix NT. Each code has its own final class, built only by its named
constructors, one per rule
([ADR-006](docs/adr/ADR-006-one-class-per-failure.md)). `$e->errorCode` is
the `NotificationCode` case and `getCode()` its integer; messages start
with `[NT_42xx]` and name the rule, and the channel or the type at fault,
quoted, never a recipient's id (Specification E-047); the channel or the
type is also typed data (`$e->channel`, `$e->type`). Every exception
implements `NotificationException` and extends the kariricode/exception
base of its family
([ADR-005](docs/adr/ADR-005-exceptions-and-the-nt-code-block.md)); the
interfaces `InvalidNotificationException` (4200–4203) and
`NotificationConfigurationException` (4220–4222) take the failures of
their codes. A failed delivery is not an exception: its channel's
exception is in the result.

| Code | `NotificationCode` case | Exception (interface) | Family | Named constructors | Meaning |
|---|---|---|---|---|---|
| NT-4200 | `InvalidRecipientId` | `InvalidRecipientIdException` (`InvalidNotificationException`) | Validation | `malformed()` | an id that is empty, over 256 bytes, not UTF-8 or with a control character |
| NT-4201 | `InvalidChannelName` | `InvalidChannelNameException` (`InvalidNotificationException`) | Configuration | `malformed()` | a channel name outside the rule |
| NT-4202 | `InvalidType` | `InvalidNotificationTypeException` (`InvalidNotificationException`) | Configuration | `malformed()` | a type that is not dot-separated segments, up to 128 characters |
| NT-4203 | `InvalidChannelList` | `InvalidChannelListException` (`InvalidNotificationException`) | Configuration | `notAChannelName()`, `channelTwice()` | a list with a name outside the rule, or a name twice |
| NT-4220 | `NoChannels` | `NoChannelsException` (`NotificationConfigurationException`) | Configuration | `forNotifier()` | a notifier without a channel |
| NT-4221 | `DuplicateChannel` | `DuplicateChannelException` (`NotificationConfigurationException`) | Configuration | `named()` | two channels with one name |
| NT-4222 | `UnknownChannel` | `UnknownChannelException` (`NotificationConfigurationException`) | Configuration | `named()` | a channel the notifier does not have |

```php
use KaririCode\Notification\Core\Channel\InMemoryChannel;
use KaririCode\Notification\Exception\NotificationCode;
use KaririCode\Notification\Exception\NotificationException;
use KaririCode\Notification\Notification;
use KaririCode\Notification\Notifier;
use KaririCode\Notification\Recipient;

$fax = new class implements Notification {
    public function type(): string
    {
        return 'legacy.fax';
    }

    public function channels(Recipient $recipient): array
    {
        return ['fax'];
    }
};

try {
    new Notifier([new InMemoryChannel('email')])->notify(Recipient::of('user:42'), $fax);
} catch (NotificationException $e) {
    var_dump($e->errorCode === NotificationCode::UnknownChannel);   // bool(true)
    echo $e->getMessage(), "\n";   // [NT_4222] The notification asks for channel "fax", which the notifier does not have.
}
```

## Upgrading from 2.x

3.0.0 gives each failure its own final class (ADR-006) and moves to
kariricode/email 3.0 and kariricode/webhook 3.0, whose failures are also
one class each. The codes keep their values.

| 2.x | 3.0 |
|---|---|
| `InvalidNotificationException::invalidRecipientId()` | `InvalidRecipientIdException::malformed()` |
| `InvalidNotificationException::invalidChannelName()` | `InvalidChannelNameException::malformed($channel)` |
| `InvalidNotificationException::invalidType()` | `InvalidNotificationTypeException::malformed($type)` |
| `InvalidNotificationException::invalidChannelList($rule)` | `InvalidChannelListException::notAChannelName($channel)`, `channelTwice($channel)` |
| `NotificationConfigurationException::noChannels()` | `NoChannelsException::forNotifier()` |
| `NotificationConfigurationException::duplicateChannel($name)` | `DuplicateChannelException::named($channel)` |
| `NotificationConfigurationException::unknownChannel($name)` | `UnknownChannelException::named($channel)` |

- `InvalidNotificationException` and `NotificationConfigurationException`
  are interfaces now, so a `catch` of them keeps working.
- 4201 to 4203 are Configuration failures, no longer Validation ones: a
  channel's name, a notification's type and its list of channels are
  written in the application's code, which no caller of a request can
  correct (E-076). A `catch` of `KaririCode\Contract\Exception\Validation`
  takes only 4200 now.
- The messages of 4201 to 4203 name the channel or the type at fault.
- The channels' results carry the failures of kariricode/email 3.0 and
  kariricode/webhook 3.0; their retry decisions are unchanged.

## Conformance

This revision declares KaririCode Specification 4.8.1, ARFA 1.3 level 1 and
ASVS 5.0 level 1 (`composer.json`, `extra.kariricode`). Its quality record,
measured on the CI run of the revision, is
[QD-V480-COMPLIANCE](docs/quality/QD-V480-COMPLIANCE.md).

| Standard | Declared in `composer.json` |
|---|---|
| KaririCode Specification | 4.8.1 |
| ARFA | 1.3, level 1 |
| OWASP ASVS | 5.0, level 1 |
| Error codes | NT 4200–4299 |

The ASVS 5.0 requirements the package touches, with the tests behind them:
[SECURITY.md](SECURITY.md#asvs-50-requirement-map).

## Compatibility

The 27 public types are all tagged `@api` and covered: within 3.x, a
release does not remove or rename a type, a public method, a public
property, a constant or an enum case, and does not change a signature in a
way that breaks a caller (KaririCode Specification 4.8 §32.3). The promise
also covers the codes of `NotificationCode`, the values of the enums, and
the result each channel gives for each outcome of its package. Message
texts are not part of it
([ADR-004](docs/adr/ADR-004-scope-and-the-compatibility-promise.md)).

## Development

The tools come from [KaririCode Devkit](https://github.com/KaririCode-PHP/devkit)
(`kcode`): `devkit.php` pins them, `devkit.lock` locks what they install,
and they run the configs committed at the root; nothing is in
`require-dev`. Install kcode 1.14.2 once, on PHP 8.4, then:

```bash
composer install    # the runtime dependencies, from composer.lock
kcode init          # the toolchain pinned in devkit.php, into .kcode/
composer check      # every gate CI runs, in order
composer security   # validate, audit of both locks, secret scan
composer sbom       # CycloneDX 1.5 to sbom.cdx.json
```

| Composer script | Runs | Checks |
|---|---|---|
| `cs-check`, `cs-fix` | `kcode cs:fix --check`, `kcode cs:fix` | PER Coding Style 3.0 |
| `phpstan` | `kcode run phpstan analyse` | PHPStan at level max, no baseline |
| `psalm` | `kcode run psalm` | Psalm at error level 1, no baseline |
| `complexity` | `kcode complexity` | the budgets of Spec §13 |
| `perf-audit` | `kcode perf:audit` | the loops of Spec §13.3 |
| `test`, `test-unit`, `test-conformance` | `kcode test` | every suite, or one |
| `mutation` | `kcode run infection` | MSI and covered MSI of at least 80% |
| `check` | the scripts above, in CI order | every gate |
| `security` | `composer audit` of both locks, `kcode secret:scan` | advisories and secrets |
| `sbom` | `kcode sbom` | a CycloneDX 1.5 SBOM |
| `assure` | `kcode assure` | the gates of `check` and the dependency audit, as one decision |

The suites need no network: the email channel is tested against the
in-memory transport of kariricode/email and its failures, the webhook
channel against a scripted sender behind a real dispatcher.
`kcode spec:check` checks `composer.json` and the root configs against the
Specification, `kcode docs:examples:run` runs the PHP examples of this
README, and `kcode docs:verify`, `docs:lint` and `docs:references` check the
documentation, its links and their anchors.

## Documentation

- [SPEC-001: kariricode/notification 3.0.0](docs/spec/SPEC-001-notification.md)
- [Architecture decision records](docs/adr) (6)
- [QD-V480-COMPLIANCE: kariricode/notification](docs/quality/QD-V480-COMPLIANCE.md)
- [QD-V460-COMPLIANCE: kariricode/notification](docs/quality/QD-V460-COMPLIANCE.md)
- [KaririCode\Notification — Documentation](docs/README.md)

## Security

The package sends only what a notification built for a channel, to the
route the recipient has for it. Email goes through `kariricode/email`, which
verifies TLS and refuses header injection; webhooks go through
`kariricode/webhook`, which signs every attempt and refuses internal
addresses (ASVS 5.0 V1.3.6). Messages of exceptions never carry a
recipient's id. See [SECURITY.md](SECURITY.md) for the threat model.

Report a vulnerability privately, as [SECURITY.md](SECURITY.md) describes;
please do not open a public issue.

## Contributing

See [CONTRIBUTING.md](CONTRIBUTING.md) for the setup and the code rules.
Questions and bug reports go to
[GitHub issues](https://github.com/KaririCode-PHP/notification/issues); pull
requests must pass `composer check`.

## Changelog

See [CHANGELOG.md](CHANGELOG.md).

## License

[MIT](https://github.com/KaririCode-PHP/devkit/blob/main/LICENSE) © Walmir Silva / KaririCode Framework
