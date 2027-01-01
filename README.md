# KaririCode Notification

[![CI](https://github.com/KaririCode-PHP/notification/actions/workflows/ci.yml/badge.svg)](https://github.com/KaririCode-PHP/notification/actions/workflows/ci.yml)
[![Packagist](https://img.shields.io/packagist/v/kariricode/notification)](https://packagist.org/packages/kariricode/notification)
[![PHP](https://img.shields.io/badge/PHP-%5E8.4-777BB4)](composer.json)
[![License](https://img.shields.io/badge/license-MIT-green)](LICENSE)
[![ARFA](https://img.shields.io/badge/ARFA-1.3%20level%201-blue)](#conformance)
[![ASVS](https://img.shields.io/badge/ASVS-5.0%20level%201-blue)](SECURITY.md)
[![Spec](https://img.shields.io/badge/Spec-4.11.0-blue)](https://github.com/KaririCode-PHP/specification/releases/tag/v4.11.0)

Notifications to one recipient by email, webhook or your own channel, with preferences, fallback and a result for each.

An invoice is paid: the customer expects an email, their ERP expects a webhook, and
some customers asked for no email at all. This library sends one notification to one
recipient over the channels that fit, respects the recipient's choices, and says what
happened on each channel, so your code knows what to try again.

Use it for invoice and order notices, for security alerts and login codes that try
one channel after another, or to tell a partner's system about an event. It needs no
framework. Email needs an SMTP server and webhooks need outbound HTTPS; tests need
neither.

## Contents

- [Overview](#overview)
- [Features](#features)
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

You write a notification as a class: its type, the channels to try, and the content
for each channel. A recipient is an id with one route for each channel, such as an
email address or a webhook endpoint. The notifier puts the two together. It sends now,
in the order the notification asks for, and returns one result for each channel.

| You want to | Use | See |
|---|---|---|
| send the same event by email and to a customer's system | one notification with content for both | [Usage](#usage) |
| send a login code by the first channel that works | the first-success strategy | [Strategies and preferences](#strategies-and-preferences) |
| respect "no marketing by email" | the preferences, asked before each channel | [Strategies and preferences](#strategies-and-preferences) |
| add SMS, push or chat | a channel of your own | [Channels](#channels) |
| send invoices to finance and alerts to operations | two email channels with different names | [Channels](#channels) |
| try again later only what can still work | the retryable failures, with a time when it is known | [Results](#results) |
| check in a test who was told what | the in-memory channel | [Strategies and preferences](#strategies-and-preferences) |

**Boundaries.** The application stores the preferences, the addresses and the history,
writes the content, and decides when to send and when to retry. The neighbouring
packages are [email](https://github.com/KaririCode-PHP/email) and
[webhook](https://github.com/KaririCode-PHP/webhook), which do the sending and come with
this one; [queue](https://github.com/KaririCode-PHP/queue), to send in the background;
and [template](https://github.com/KaririCode-PHP/template), to render the content.

## Features

- **Channels.** Email through any transport of `kariricode/email`; signed webhooks
  through `kariricode/webhook`; an in-memory channel for tests; and an interface for
  SMS, push or anything else. [Channels](#channels)
- **Content for each channel.** An email body never leaves as a webhook: a channel
  sends only what the notification wrote for it, and is skipped when there is nothing.
  [Notifications and recipients](#notifications-and-recipients)
- **Routes.** Each recipient carries its own address for each channel; a channel
  without a route is skipped.
  [Notifications and recipients](#notifications-and-recipients)
- **Strategies.** Every channel, the default, or one after another until one sends.
  [Strategies and preferences](#strategies-and-preferences)
- **Preferences.** One question before each channel, which your code answers by
  recipient, notification and channel. Without it, everything is allowed.
  [Strategies and preferences](#strategies-and-preferences)
- **Results.** Sent, with the receipt; skipped, with the reason; or failed, with
  whether another attempt can help and, for webhooks, when. A failed delivery on the
  email and webhook channels is a result and not an exception. [Results](#results)
- **Checks before sending.** An unknown channel, a repeated name or a malformed type
  throws a coded exception before any channel is tried. [Errors](#errors)

## Requirements

PHP ^8.4, `kariricode/email` ^3.0 and `kariricode/webhook` ^3.0 (the two
channels; Composer installs 3.1.0 or later of both, the first that accept
Exception 3), and `kariricode/exception` ^3.0 (the family bases and the
registry of the NT block of codes).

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
<?php

declare(strict_types=1);

require 'vendor/autoload.php';

use KaririCode\Email\Address;
use KaririCode\Email\Email;
use KaririCode\Email\Core\Transport\InMemoryTransport;
use KaririCode\Notification\Core\Channel\EmailChannel;
use KaririCode\Notification\Core\Channel\ToEmail;
use KaririCode\Notification\Core\Channel\ToWebhook;
use KaririCode\Notification\Core\Channel\WebhookChannel;
use KaririCode\Notification\Core\Result\ChannelStatus;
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
    echo $channel->channel, ': ', $channel->status->value, "\n";
}

assert($result->delivered());
assert(array_column($result->channels, 'status', 'channel') === ['email' => ChannelStatus::Sent, 'webhook' => ChannelStatus::Sent]);
```

It prints `email: sent` and `webhook: sent`.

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
code that needs one way to arrive, though a second copy is possible
([Limits](#limits)). `Strategy::AtMostOne` also stops at a channel that may
have sent, and skips the rest as `MayDuplicate`: for a notice where a second
copy is worse than none. `Preferences` decide, before each
channel, whether the recipient accepts this notification there; a refusal
skips the channel as `OptedOut`. Here push is refused, so SMS carries the
code and email is not needed:

```php
use KaririCode\Notification\Core\Channel\InMemoryChannel;
use KaririCode\Notification\Core\Result\ChannelStatus;
use KaririCode\Notification\Core\Result\SkipReason;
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

[$push, $sms, $email] = $result->channels;

assert($push->skipReason === SkipReason::OptedOut);
assert($sms->status === ChannelStatus::Sent);
assert($email->skipReason === SkipReason::NotNeeded);
```

## Results

`notify()` returns a `NotificationResult`: the type, the recipient's id, and
one `ChannelResult` per channel asked for, in order.

| Status | Set | Meaning |
|---|---|---|
| `Sent` | `receipt`: the email's `SentMessage`, the webhook's `DeliveryResult` | the channel handed the notification on |
| `Skipped` | `skipReason`: `NotSupported`, `NoRoute`, `OptedOut`, `NotNeeded`, `MayDuplicate` | the channel was not tried |
| `Failed` | `failure`, `retryable`, `unconfirmed`, and `retryAt` when the channel knows | the channel tried and did not send, or, when `unconfirmed`, nobody knows whether it did |

`delivered()` says whether a channel sent, `failures()` lists the failed
channels and `retryable()` the ones another attempt can help. `retry()` says
what is still to be tried: a `Retry` with the channels, the strategy, the
number of the next attempt and its time, or `null` when nothing is left,
because no failure is retryable or because a channel has ended the
notification by its strategy.

The notifier keeps no state: an application that sends in the background runs
it in a job of its queue, and gives the `Retry` to the next job.
`Notifier::retry()` asks the preferences again and makes the next attempt on
the channels that are left. The webhook channel follows the schedule of its
dispatcher and ends with a final failure; for the other channels the job
decides after how many attempts it stops:

```php
// illustrative — a job in the queue of the application
final readonly class SendNotification
{
    public function __construct(private Recipient $recipient, private Notification $notification, private ?Retry $retry = null) {}

    public function handle(Notifier $notifier, Queue $queue, ClockInterface $clock): void
    {
        $result = $this->retry === null
            ? $notifier->notify($this->recipient, $this->notification, Strategy::FirstSuccess)
            : $notifier->retry($this->recipient, $this->notification, $this->retry);
        $next = $result->retry();

        if ($next !== null && $next->attempt <= 10) {
            $queue->later(new self($this->recipient, $this->notification, $next), $next->at ?? $clock->now()->modify('+5 minutes'));
        }
    }
}
```

What your own code throws (the content methods, `Preferences` or a channel of
yours) leaves `notify()`, and the results of the channels already sent are lost:
a job that runs again sends those a second time. With
`new Notifier($channels, $preferences, defectsAreResults: true)` the exception is
the final failure of its channel, and the later channels are still tried. Look at
`failures()` then, because nothing else reports the defect.

## Channels

| Channel | Reads | Sent when | Retryable failures |
|---|---|---|---|
| `EmailChannel` | `ToEmail`, an `Address` route | the mail server takes the message | transient ones (Runtime, DeadlineExceeded, ResourceExhausted), never a message the server took without confirming, which is `unconfirmed` |
| `WebhookChannel` | `ToWebhook`, an `Endpoint` route | the endpoint answers 2xx | `Retry` and `Throttled` outcomes, with the dispatcher's `retryAt`; `unconfirmed` when no answer came back or none could be read, and after 502 and 504 |
| `InMemoryChannel` | nothing | always, keeping what it gets | none: for tests |

A channel of the application, such as SMS or push through a provider,
implements `Channel`: a name, and `send()` returning a result, or
`CountsAttempts` when its next attempt depends on how many were made. The names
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

- "Sent" means that the mail server or the endpoint took the notification, not that a
  person read it, or that the email reached the inbox.
- `Strategy::FirstSuccess` goes on after any failure, also after one that is
  `unconfirmed`: the recipient can get the notification twice. `Strategy::AtMostOne`
  stops there, and the recipient can get it not at all.
- A second `notify()` tries every channel again, also those that sent, and a webhook
  starts again at its first attempt. `retry()` tries only what is left.
- Without `defectsAreResults`, an exception from your own code (the content methods,
  `Preferences` or a channel of yours) leaves `notify()`: the later channels are not
  tried, and the results of the earlier ones are lost
  ([ADR-003](docs/adr/ADR-003-results-not-exceptions.md)).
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
- A webhook whose answer was lost is retryable, and the endpoint can have it already:
  give `toWebhook()` an id that stays the same, so the receiver can drop the copy
  ([ADR-003](docs/adr/ADR-003-results-not-exceptions.md)).
- A result is for your code, not for a log. It holds the recipient's id; the receipt of
  an email holds the addresses, and a refused email keeps the server's answer, which
  often repeats the address. For a log, take the type, the channel, the status, the skip
  reason and the failure's message: the messages of the two packages hold no address
  ([ADR-003](docs/adr/ADR-003-results-not-exceptions.md)).

## Architecture

| Path | Files | Role |
|---|---|---|
| `src` | 6 | `Notification`, `Recipient`, `Notifier`, `Strategy`, `Preferences`, `AllowAll` |
| `src/Core/Channel` | 7 | `Channel`, `CountsAttempts`, `EmailChannel` with `ToEmail`, `WebhookChannel` with `ToWebhook`, `InMemoryChannel` |
| `src/Core/Result` | 5 | `NotificationResult`, `ChannelResult`, `ChannelStatus`, `SkipReason`, `Retry` |
| `src/Exception` | 12 | `NotificationCode`, `NotificationException`, two interfaces and eight exceptions |
| `tests` | 20 | Unit (the channels against an in-memory transport and a scripted webhook sender), Conformance |

Details: [docs/README.md](docs/README.md).

## Ecosystem

```text
application ── Notifier::notify(recipient, notification, strategy)
                  ├─ Preferences::allows()            per channel, before it is tried
                  ├─ EmailChannel   ─▶ ToEmail   ─▶ kariricode/email Transport   ─▶ mail server
                  ├─ WebhookChannel ─▶ ToWebhook ─▶ kariricode/webhook Dispatcher ─▶ HTTPS endpoint
                  └─ Channel of the application (SMS, push, …)
               ◀─ NotificationResult: one ChannelResult per channel
kariricode/exception ^3.0   family bases · NT 4200–4299
```

The package builds on kariricode/email, kariricode/webhook and
kariricode/exception. A queue that runs notifications in the background, a
template engine that renders their content, and a store of preferences sit
around it.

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
interfaces `InvalidNotificationException` (4200–4204) and
`NotificationConfigurationException` (4220–4222) take the failures of
their codes. A failed delivery is not an exception: its channel's
exception is in the result.

| Code | `NotificationCode` case | Exception (interface) | Family | Named constructors | Meaning |
|---|---|---|---|---|---|
| NT-4200 | `InvalidRecipientId` | `InvalidRecipientIdException` (`InvalidNotificationException`) | Validation | `malformed()` | an id that is empty, over 256 bytes, not UTF-8 or with a control character |
| NT-4201 | `InvalidChannelName` | `InvalidChannelNameException` (`InvalidNotificationException`) | Configuration | `malformed()` | a channel name outside the rule |
| NT-4202 | `InvalidType` | `InvalidNotificationTypeException` (`InvalidNotificationException`) | Configuration | `malformed()` | a type that is not dot-separated segments, up to 128 characters |
| NT-4203 | `InvalidChannelList` | `InvalidChannelListException` (`InvalidNotificationException`) | Configuration | `notAChannelName()`, `channelTwice()` | a list with a name outside the rule, or a name twice |
| NT-4204 | `InvalidRetry` | `InvalidRetryException` (`InvalidNotificationException`) | Configuration | `attemptBelowOne()` | a retry whose attempt is below 1 |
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
    assert($e->errorCode === NotificationCode::UnknownChannel);
    assert($e->getMessage() === '[NT_4222] The notification asks for channel "fax", which the notifier does not have.');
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

This revision declares KaririCode Specification 4.11.0, ARFA 1.3 level 1 and ASVS 5.0 level 1 (`composer.json`, `extra.kariricode`). Its quality record is [QD-V4110-COMPLIANCE](docs/quality/QD-V4110-COMPLIANCE.md).

| Standard | Declared in `composer.json` |
|---|---|
| KaririCode Specification | 4.11.0 |
| ARFA | 1.3, level 1 |
| OWASP ASVS | 5.0, level 1 |
| Error codes | NT 4200–4299 |

The ASVS 5.0 requirements the package touches, with the tests behind them:
[SECURITY.md](SECURITY.md#asvs-50-requirement-map).

## Compatibility

The 30 public types are all tagged `@api` and covered: within 3.x, a
release does not remove or rename a type, a public method, a public
property, a constant or an enum case, and does not change a signature in a
way that breaks a caller (KaririCode Specification 4.11.0 §32.3). The promise
also covers the codes of `NotificationCode`, the values of the enums, and
the result each channel gives for each outcome of its package. Message
texts are not part of it
([ADR-004](docs/adr/ADR-004-scope-and-the-compatibility-promise.md)).

## Development

The tools come from [KaririCode Devkit](https://github.com/KaririCode-PHP/devkit)
(`kcode`): `devkit.php` pins them, `devkit.lock` locks what they install,
and they run the configs committed at the root; nothing is in
`require-dev`. Install once, on PHP 8.4, the release that
[ci.yml](.github/workflows/ci.yml) pins by version and SHA-256, then:

```bash
composer install    # the runtime dependencies, from composer.lock
kcode init          # the toolchain pinned in devkit.php, into .kcode/
composer check      # every gate CI runs, in order
composer security   # validate, audit of both locks, secret scan, fail-closed tests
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
| `security` | `composer audit` of both locks, `kcode secret:scan`, `kcode test --group=fail-closed` | advisories, secrets, and that faults end in a refusal |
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

- [SPEC-001: kariricode/notification 3.1.0](docs/spec/SPEC-001-notification.md)
- [Architecture decision records](docs/adr) (6)
- [QD-V4110-COMPLIANCE: kariricode/notification 3.1.0](docs/quality/QD-V4110-COMPLIANCE.md)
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
