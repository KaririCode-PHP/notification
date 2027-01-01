# Security Policy

## Policy boundaries

This policy covers official KaririCode releases and this repository's
published material. An upstream flaw is in scope even if first found in a
downstream application. Use synthetic data in reports; do not send credentials,
customer data, or production dumps.

Application teams review their integrations and operate their own deployments.
This policy does not offer incident response for third-party systems, a fixed
service level, or any additional warranty. It does not change the applicable
license, separate written agreements, or rights and obligations under
applicable law. This policy is not permission to test any system.

## Supported versions

| Version | Supported |
|---|---|
| 3.x | yes |
| < 3.0 | no |

## Reporting a vulnerability

Report it privately through GitHub's
[security advisories](https://github.com/KaririCode-PHP/notification/security/advisories/new),
or by e-mail to [security@kariricode.org](mailto:security@kariricode.org). Please do not open a public
issue.

## Risk-based remediation targets

For supported releases, a confirmed vulnerability in this package, in a runtime
dependency or in the tools that build a release is corrected within these
calendar days, counted from the day its severity is confirmed (ASVS 5.0 V15.1.1):

| Priority | Remediation target |
|---|---|
| Critical or actively exploited | Immediate triage; within 7 days |
| High | Within 30 days |
| Medium | Within 90 days |
| Low | Within 180 days |

They are targets, not guarantees. Specification §24.6 applies as well: a report is
acknowledged within 7 days and triaged within 14, in private, and disclosure is
coordinated. A stricter deadline of another policy comes first. An exception
records its reason, the mitigation, an owner and an expiry date.

## Threat model

The package decides where a notification goes; the packages under its
channels decide how it travels. It defends these things:

| Threat | Defence |
|---|---|
| Content written for one channel reaches another: an email body posted as a webhook, a URL taken for an address | a channel sends only what the notification built through its own interface, to a route of its own type (ADR-001) |
| A notification goes to a channel the recipient refused | the preferences are asked before each channel, also in a retry, and a refusal skips it; preferences that throw send nothing on that channel (ADR-002) |
| A notification names a channel by mistake and is sent half-way | the type and the whole list are checked before any channel is tried (NT_4202, NT_4203, NT_4222) |
| A failure on one channel stops the others, or hides that one channel sent | each channel ends with its own result; failures are results, not exceptions (ADR-003). Exceptions of the application's own code are results with `defectsAreResults`; without it they leave the notifier, and the results of the channels already sent are lost |
| A notification arrives twice | an email that the server took without confirming it is a final failure, never retryable, so no retry repeats it; a webhook whose answer was lost is retryable, and its receiver drops the copy by the id, which `toWebhook()` has to keep the same (ADR-003). `NotificationResult::retry()` names nothing once a channel ended the notification by its strategy, and `Strategy::AtMostOne` tries no channel after one that may have sent. Not covered: `Strategy::FirstSuccess` goes on to the next channel after an unconfirmed failure |
| A webhook URL of a customer reaches the sender's network; a webhook is forged | the webhook channel sends through kariricode/webhook: public addresses only, TLS verified, no redirects, every attempt signed |
| Email headers are injected, or TLS is not checked | the email channel sends through kariricode/email: header values on one line, certificates and host names verified |
| A recipient's id or address ends up in a log through an exception | messages name the rule and the channel, never the id or a route (Specification E-047). Not covered: a result that the application logs as a whole, which holds the id and, for email, the addresses |

Out of scope, by design:

- How many notifications a recipient gets: the application's, with a rate
  limiter around `notify()` or inside `Preferences` (ASVS 5.0 V2.4.1 for
  anti-automation).
- What a notification says: content built from user input is encoded by
  the notification for its channel (HTML for an email body, JSON for a
  webhook, which kariricode/webhook encodes).
- The store of preferences and of who was notified.

## ASVS 5.0 requirement map

The target is level 1; ASVS verifies applications, so each row names what
the package does and what stays with the application. The requirement text
is summarized here; the authoritative wording is in
[OWASP ASVS 5.0.0](https://github.com/OWASP/ASVS/tree/v5.0.0), chapters V1
and V12.

| Requirement | Level | What the package does | Left to the application | Evidence |
|---|---|---|---|---|
| V1.3.6 outbound requests built from untrusted data are validated against an allowlist, against SSRF | 2 | sends webhooks only through a kariricode/webhook dispatcher, whose sender refuses internal addresses | keep the list of endpoints customers registered | `WebhookChannelTest::aFinalOutcomeIsNotRetryable` |
| V1.3.11 user input is sanitized before it reaches mail systems, against SMTP and IMAP injection | 2 | sends email only as kariricode/email messages, which refuse line breaks in headers | build the content through `Email` | `EmailChannelTest::anEmailThatBreaksARuleIsAFinalFailure` |
| V12.3.1 outbound connections use TLS with no fallback to plain text | 2 | sends only through the transport and the dispatcher of the two packages, which never fall back | choose an SMTP setting with TLS | `EmailChannelTest` and `WebhookChannelTest` for the way through the two packages; TLS itself is tested there: row V12.3.1 in the SECURITY.md of [email](https://github.com/KaririCode-PHP/email/blob/main/SECURITY.md) and of [webhook](https://github.com/KaririCode-PHP/webhook/blob/main/SECURITY.md) |

## Supply chain

- Runtime dependencies: `kariricode/email` and `kariricode/webhook`, the two
  channels, and `kariricode/exception`, the family bases and the code
  table; together they need `kariricode/contract`, `psr/clock` and
  `ext-openssl`.
- `composer.lock` is committed. `composer security` validates the manifest,
  audits the runtime lock and the toolchain lock (`.kcode/composer.lock`)
  for advisories, scans the tree for secrets and runs the fail-closed tests
  (`kcode test --group=fail-closed`).
- `composer sbom` writes a CycloneDX document; CI keeps it as a build
  artifact.
- CI installs kcode with a verified checksum, pins every action by its full
  commit SHA and runs the dependency review on pull requests.
- Release tags are created and signed by the maintainer (Specification 4.11.0
  §32.2).
