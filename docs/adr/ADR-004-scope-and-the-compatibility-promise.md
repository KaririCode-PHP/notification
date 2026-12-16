# ADR-004 — Scope and the Compatibility Promise

**Status:** Accepted
**Date:** 2026-12-16

## Context

The 2025 design of this package covered SMS through five providers, push
through FCM, APNs and OneSignal, WebSocket and in-app channels, templates,
scheduling, batching, delivery tracking, events, metrics and queue jobs.
Each provider needs credentials, an HTTP client and a test account, and
changes its API on its own calendar. KaririCode Specification 4.6.0 §32.3
asks each public type to carry one tier, and §17.4 asks for the limits,
each with the record that tracks it.

## Decision

- 1.0.0 holds the notification model and recipients (ADR-001), the
  notifier with its strategies and preferences (ADR-002), the results and
  the email, webhook and in-memory channels (ADR-003).
- Left out, each with where it belongs:
  - SMS, push, chat and in-app channels: a `Channel` of the application,
    or a later package per provider;
  - templates: the notification builds its content, with any template
    engine, kariricode/template among them;
  - queues, scheduling, batching and retries: the application's queue,
    such as kariricode/queue, around `notify()`;
  - rate limits per recipient: kariricode/rate-limiter, around `notify()`
    or inside `Preferences`;
  - a store of preferences, delivery tracking, events and metrics: the
    application, from its data and from `NotificationResult`.
- The runtime depends on `kariricode/email`, `kariricode/webhook` and
  `kariricode/exception` only.
- Every type is `@api`; there is no `@internal` or `@experimental` type.
- Within 1.x, a release does not remove or rename an `@api` type, a public
  method, a public property, a constant or an enum case, does not change a
  signature in a way that breaks a caller, and does not change the codes
  of `NotificationCode`, the values of the enums, or the result a channel
  gives for an outcome of its package. It may change message texts.

## Consequences

- The two channels that ship are the ones whose packages the ecosystem
  already guards: TLS for email, signatures and the address guard for
  webhooks.
- An application with SMS writes one class, `Channel`, and gets the
  strategies, the preferences and the results for free.

## Alternatives Considered

- **Provider channels in 1.0.0.** Rejected for the reasons above.
- **The email and webhook channels in separate packages.** Rejected for
  1.0.0: both dependencies are small, need no service, and depend on
  nothing heavier than kariricode/exception; a split can come later
  without breaking `Channel`.

## References

- KaririCode Specification 4.6.0 §17.4 (limits) and §32.3 (tiers).
- Semantic Versioning 2.0.0: https://semver.org/
