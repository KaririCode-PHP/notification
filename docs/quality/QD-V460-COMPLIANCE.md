# QD-V460-COMPLIANCE: kariricode/notification

Quality record against KaririCode Specification 4.6.0 (§29.4), written from
measured runs on 2026-12-16 of the branch that became 1.0.0: every command
below ran on PHP 8.4.28 with KaririCode Devkit 1.8.0 (`kcode.phar`, SHA-256
`ceb1ad0875cf3ddeea85d073d5339d8b768903a0b3b40a8b9b3ce059338d025d`), the tools
locked in `devkit.lock` and the runtime locked in `composer.lock`
(kariricode/email 1.0.0, kariricode/webhook 1.0.0, kariricode/exception
2.1.4, kariricode/contract 2.16.0, psr/clock 1.0.0). CI repeats the gates on
PHP 8.4 and the suites on PHP 8.5 with the lowest dependencies. The
component version is the first release (1.0.0).

**Status: PASS** — every §29.1 check that applies ran and passed.

**Standards:** Specification 4.6.0; ARFA 1.3 level 1; ASVS 5.0 level 1 (`composer.json`, `extra.kariricode`).

## Gates (§29.1)

| Check | Command | Budget | Measured | Result |
|---|---|---|---|---|
| Code style | `composer cs-check` | 0 files to fix, @PER-CS3x0 | Found 0 of 38 files that can be fixed | pass |
| Static analysis | `composer phpstan` | level max, 0 errors, no baseline | no errors | pass |
| Type coverage | `composer psalm` | error level 1, 0 errors, no baseline | no errors; types inferred for 100% of the code | pass |
| Complexity | `composer complexity` | §13 budgets | 44 methods within the §13 budgets of the Specification 4.6.0; 0 accepted breaches | pass |
| Algorithmic cost | `kcode perf:audit` | 0 findings outside the baseline | 20 file(s), 0 finding(s), 0 accepted by the baseline | pass |
| Instruction counts | `kcode perf:cachegrind` | the declared benchmarks against their baseline | none declared: the README states no performance number | not applicable |
| Tests | `composer test` | every suite passes; failOn* set | 96 tests, 252 assertions (unit, conformance) | pass |
| Mutation | `composer mutation` | MSI and covered MSI ≥ 80% | 122 mutants, 122 killed, 0 escaped; MSI 100%, mutation code coverage 100% | pass |
| Security | `composer security` | no advisory; secret scan clean | no advisory in the runtime or the toolchain; secret-scan: 0 finding(s); self-test ok | pass |
| Specification | `kcode spec:check` | 0 failed | passed (8 passed, 0 warning(s), 0 failed, 0 incomplete) | pass |
| Examples (§17.3) | `kcode docs:examples:run` | 0 failed | 5 examples: 3 passed, 0 failed, 2 illustrative not run | pass |

PHPStan and Psalm run without a baseline, and the complexity baseline
(`tools/complexity-baseline.json`) and the `perf:audit` baseline are empty.

## Lowest dependencies

`composer update --prefer-lowest` resolves kariricode/contract 2.14.1,
kariricode/exception 2.1.4, kariricode/email 1.0.0, kariricode/webhook
1.0.0 and psr/clock 1.0.0; the suites pass on them (96 tests). CI repeats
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

CI repeats every row above on each push to `main` and on pull requests. The
first run of `main`, at commit `eb8bedc8106a9e562f38d6d9b38e6fc02304d614`
(the merge of pull request #1), passed every job:
[run 49874134863](https://github.com/KaririCode-PHP/notification/actions/runs/49874134863).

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
