# KaririCode\Notification — Documentation

Where each decision about `kariricode/notification` 3.x is written down, and how to verify it. The package follows KaririCode Specification 4.11.0 and ARFA 1.3 level 1, and sends notifications through kariricode/email and kariricode/webhook.

## Architecture

```text
   application
       │ notify(Recipient, Notification, Strategy)
       ▼
   ┌──────────────────────────────────────────────────────────────┐
   │ Notifier                                                     │  ADR-002
   │   type and channel list checked first (NT_4202, 4203, 4222)  │
   │   for each channel, in order:                                │
   │     the strategy has ended     → Skipped NotNeeded           │
   │     Preferences::allows()      → Skipped OptedOut            │
   │     Channel::send()            → Sent · Skipped · Failed     │  ADR-003
   └──────┬────────────────────────┬────────────────────┬─────────┘
          │ EmailChannel            │ WebhookChannel      │ Channel of the application
          │ ToEmail + Address       │ ToWebhook + Endpoint│
          ▼                         ▼                     ▼
   kariricode/email Transport  kariricode/webhook Dispatcher   SMS, push, …
          │                         │
          ▼                         ▼
   NotificationResult: one ChannelResult per channel; retry() → Notifier::retry()  (ADR-003)
   errors → NotificationException: one final class per code, [NT_42xx]  (ADR-005, ADR-006)
```

## Documents

| Document | Question it answers |
|---|---|
| [ADR-001](adr/ADR-001-notifications-recipients-and-routes.md) | What a notification and a recipient are, and why content comes per channel |
| [ADR-002](adr/ADR-002-the-notifier.md) | How the notifier picks and tries channels, with strategies and preferences |
| [ADR-003](adr/ADR-003-results-not-exceptions.md) | Why a failed delivery is a result, and what each channel gives for each outcome |
| [ADR-004](adr/ADR-004-scope-and-the-compatibility-promise.md) | What 1.0.0 leaves out, and what a 1.x release may not change |
| [ADR-005](adr/ADR-005-exceptions-and-the-nt-code-block.md) | Which family each exception belongs to, and how the NT block is laid out |
| [ADR-006](adr/ADR-006-one-class-per-failure.md) | Why each code has its own final class, and why 4201 to 4203 are Configuration failures |
| [SPEC-001](spec/SPEC-001-notification.md) | Normative behaviour: the types, recipients, the notifier, the channels and their results |
| [QD-V4110-COMPLIANCE](quality/QD-V4110-COMPLIANCE.md) | Gate results of 3.1.0 against Specification 4.11.0 |
| [QD-V480](quality/QD-V480-COMPLIANCE.md) | Specification 4.8.1 gate evidence, with its status |
| [QD-V460](quality/QD-V460-COMPLIANCE.md) | Specification 4.6.0 gate evidence, with its status |
| [SECURITY](../SECURITY.md) | How to report a vulnerability; the threat model and the ASVS map |

## ARFA 1.3 — declared level 1

| Principle | Status | Evidence |
|---|---|---|
| P1 Immutable State | met | every class but `InMemoryChannel`, which keeps the record of a test, and the exceptions is `final readonly`; the notifier keeps no state, as SpecConformanceTest checks |
| P2 Reactive Flow | level 2 | not in this package: `notify()` sends now; a queue around it makes sending asynchronous |
| P3 Adaptive Context | level 2 | not in this package |
| P4 Protocol Agnosticism | met | a notification knows no transport; email and webhooks live behind `Channel`, and another channel implements the same interface |
| P5 Continuous Observability | not applicable | recommended at level 1; the package exports no telemetry, but every result carries its channel's status and coded failure for the application to record; the receipt of an email holds addresses and is not for a log |

## Layout

```text
kariricode-notification/
├── src/
│   ├── Notification.php, Recipient.php, Notifier.php, Strategy.php, Preferences.php, AllowAll.php
│   ├── Core/
│   │   ├── Channel/      Channel, CountsAttempts, EmailChannel, ToEmail, WebhookChannel, ToWebhook, InMemoryChannel
│   │   └── Result/       NotificationResult, ChannelResult, ChannelStatus, SkipReason, Retry
│   └── Exception/        NotificationCode, NotificationException, two interfaces and eight exceptions
├── tests/
│   ├── Unit/             the recipient, the notifier, the results, each channel, the exceptions
│   ├── Conformance/      Specification 4.11.0 rules over src/, the exception shape, the test names, the code block registry
│   └── Support/          sample notifications, a failing transport, a scripted webhook sender, preferences
└── docs/                 ADRs, SPEC-001, the quality record
```
