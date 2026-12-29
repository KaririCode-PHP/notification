# QD-V480-COMPLIANCE: kariricode/notification

Quality record against KaririCode Specification 4.8.1 (§29.4), written from
measured runs: the CI run of `main` at `eab4a0b35e771f88b07892a346c3c72d80f3c9d3`
(2026-12-18), [run 50252852753](https://github.com/KaririCode-PHP/notification/actions/runs/50252852753), on PHP 8.4.29 with
KaririCode Devkit 1.9.0 (`kcode.phar`, SHA-256
`a60e91f4e53086d371afae19967cfca9de83092665de304c2cfe7f8d24176d4b`) and the
tools locked in `devkit.lock`. The component version is 3.0.0, released from this revision.

**Status: PASS** — every §29.1 check that applies ran and passed.

**Standards:** Specification 4.8.1; ARFA 1.3 level 1; ASVS 5.0 level 1 (`composer.json`, `extra.kariricode`).

## Gates (§29.1)

| Check | Command | Budget | Measured | Result |
|---|---|---|---|---|
| Code style | `composer cs-check` | 0 files to fix, @PER-CS3x0 | Found 0 of 49 files to fix | pass |
| Static analysis | `composer phpstan` | level max, 0 errors, no baseline | no errors | pass |
| Type coverage | `composer psalm` | error level 1, 0 errors, no baseline | no errors | pass |
| Complexity | `composer complexity` | §13 budgets | 50 methods within the §13 budgets of the Specification 4.8.0; 0 accepted breaches | pass |
| Algorithmic cost | `kcode perf:audit` | 0 findings outside the baseline | 27 file(s) in 17 ms, 0 finding(s), 0 accepted by the baseline | pass |
| Instruction counts | `kcode perf:cachegrind` | the declared benchmarks against their baseline | none declared: the README states no performance number, and the component is not on the request path: an application notifies per event it chooses, not on every request it serves (E-078) | not applicable |
| Tests | `composer test` | every suite passes; failOn* set | 108 tests, 313 assertions (unit, conformance) | pass |
| Mutation | `composer mutation` | MSI and covered MSI ≥ 80% | covered-code MSI 100%, mutation code coverage 100%, 0 escaped | pass |
| Security | `composer security` | no advisory; secret scan clean | no advisory, secret-scan: 0 finding(s) | pass |
| Specification | `kcode spec:check` | 0 failed | passed (7 passed, 1 warning(s), 0 failed, 0 incomplete) | pass |
| Examples (§17.3) | `kcode docs:examples:run` | 0 failed | 5 examples: 3 passed, 0 failed, 2 illustrative not run. | pass |

PHPStan and Psalm run without a baseline, and the complexity baseline
(`tools/complexity-baseline.json`) and the `perf:audit` baseline are empty.

## Lowest dependencies

`composer update --prefer-lowest` resolves kariricode/contract 2.14.1,
kariricode/exception 2.1.4, kariricode/email 3.0.0, kariricode/webhook
3.0.0 and psr/clock 1.0.0; the suites pass on them (108 tests). CI repeats
this on PHP 8.5.

## The channels

The email channel is tested against the in-memory transport of
kariricode/email and against a transport that throws each family of its
failures: deferred, refused connection, timeout, rejected, refused
credentials, and a message taken without confirmation, which must not be
retryable. The webhook channel is tested through a real dispatcher of
kariricode/webhook with a scripted sender: the request it signs verifies
with `Verifier`, and 204, 500, 429 with Retry-After, 410, a lost
connection, a refused address and a last attempt each give their result.

## Reproduction

CI repeats every row above on each push to `main` and on each pull request
([run 50252852753](https://github.com/KaririCode-PHP/notification/actions/runs/50252852753)).

## Not automated

Open, not scored (E-006):

- G2: the content criteria C1–C5 of the documentation, beyond the examples
  that run.
- G3: a manual review for P0 issues.
- The coverage floors of §19.5: CI does not publish a coverage report.
- Delivery over a real network: the transports are those of
  kariricode/email and kariricode/webhook, whose own integration suites
  cover it.

## Open items

| Item | Owner |
|---|---|
| Signed tag for the release (§32.2) | author |

## Dependency verification on 2026-12-28

PHP 8.4.28 and DevKit 1.14.2. The project lock retains Exception 2.x.
The locked suite passed 108 tests.
Composer could not resolve Exception 3.0.0 with Contract 2.17.3. Email 3.0.0 requires Exception ^2.1.2 and Webhook 3.0.0–3.0.1 requires ^2.1.3.

This check does not establish release admission or change the declared conformance level.
