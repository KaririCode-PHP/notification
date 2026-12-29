# QD-V4110-COMPLIANCE: kariricode/notification

Quality record of version 3.1.0 against KaririCode Specification 4.11.0 (§29.4).
The gates ran on 2026-12-28 on revision [`88c407084`](https://github.com/KaririCode-PHP/notification/commit/88c4070842ff4377ddd25e268de20fcc0839f8c5),
with PHP 8.4.29, the official KaririCode DevKit 1.15.0 (`kcode.phar`, SHA-256
`27d68088e0d467b7c1f2a3349dab10608198415d88ef086192c7b56169a1bc9a`) and the tools locked in `devkit.lock`.
The commits after it add these results and corrections of documents, and change nothing else.

- **Status: PASS** (G1, G4 and G5)

**Standards:** Specification 4.11.0; ARFA 1.3 level 1; ASVS 5.0 level 1 (`composer.json`, `extra.kariricode`).

G6, the security gate of §24, runs on the exact commit of the release, so its result cannot be
in this file: the GitHub release carries its evidence.

## Gates (§29.1)

| Check | Command | Budget | Measured | Result |
|---|---|---|---|---|
| Static analysis | `composer phpstan` | level max, no error, no baseline | no error | pass |
| Code style | `composer cs-check` | no file to fix (`@PER-CS3x0`) | 0 of 49 files | pass |
| Complexity | `composer complexity` | budgets of §13, cognitive complexity included | 50 methods within the budgets, 0 accepted | pass |
| Algorithmic cost | `composer perf-audit` | no finding outside the baseline (§13.3) | 27 files, 0 findings, 0 accepted | pass |
| Instruction counts | `kcode perf:cachegrind` | required on the request path or with a stated performance number (§13.4) | none declared: the README states no performance number, and an application notifies per event it chooses, not on every request (E-078) | not applicable |
| Unit tests | `composer test` | every suite passes; no failure, warning, deprecation or risky test | 109 tests, 307 assertions | pass |
| Coverage | `kcode test --coverage` | §19.5: 90% of the domain, 80% overall | lines: 100.00% (114 of 114), domain 100.00% (42 of 42); branches: 100.00% (113 of 113), domain 100.00% (49 of 49); counted on a copy of `src/` in which the 9 unqualified calls of functions such as `substr()` have a leading backslash, because PHP 8.4 compiles each of them to two paths and the second one, a function of that name in the namespace, does not exist | pass |
| Mutation | `composer mutation` | MSI and covered-code MSI at least 80% (§19.4) | covered-code MSI 100%, 148 mutants | pass |
| Conformance | `composer test-conformance` | the rules of §29.2 pass | 31 tests, 103 assertions, part of the suite above | pass |
| Type coverage | `composer psalm` | error level 1, no error, no baseline | no error | pass |
| Security | `composer security` | no advisory, no secret, the fail-closed suite passes (§24) | no advisory in the project and toolchain locks, 0 secrets, 24 fail-closed tests | pass |
| Specification | `kcode spec:check` | nothing failed | 8 checks passed, 0 warnings | pass |
| Examples (§17.3) | `kcode docs:examples:run` | every example that is not illustrative runs | 30 run, 2 illustrative | pass |

## Reproduction

[CI run 52412483279](https://github.com/KaririCode-PHP/notification/actions/runs/52412483279) ran every check above except coverage,
which CI does not repeat. Coverage ran on the same revision in a container without network, with PCOV for lines and Xdebug for branches, PHP 8.4.27: `kcode test --coverage`, and PHPUnit with `--path-coverage`.

## Not automated

An independent reviewer decided these gates on 2026-12-28, on revision
`d43b6ed0b901ed261669d1c07ecdfd3d1421c683`. The reviewer is an AI agent (Claude) that wrote
none of the changes. Another such agent had reviewed the library in depth before.

| Gate | Decision | What it rests on |
|---|---|---|
| G2, the content: C1–C5 of §17.1, the README rules of §17.2, and whether each document serves its kind (§17.6) | Accepted | This review compared the README, SECURITY.md, SPEC-001, the decision records and the 3.1.0 section of the changelog with the code, and ran the 30 examples that can run. It had the texts say which versions of the email and webhook packages come with Exception 3, when a recipient can get a notification twice, when to try again after `Strategy::FirstSuccess`, and that a whole result holds addresses and does not belong in a log. |
| G3: a manual review for P0 issues | Accepted, no P0 | No critical defect is known at this commit, and under src/ only comments have changed since 3.0.1. The order of the channels, the stop after the first success and the respect for the preferences agreed with an independent model in 2,250 combinations. In 228 conversations with a scripted mail server no failure was retryable once the server could have the message, and no exception message held an address, a name or the content. |
| G4: the declared levels have evidence | Accepted | The three rows of the ASVS 5.0 map and the threat model in SECURITY.md were checked against the code and the tests they name. The default dispatcher refused eight internal addresses before any connection, and the row on TLS now points to the tests of the email and webhook packages, where the proof is. The conformance tests, which check the ARFA 1.3 level 1 rules and the declarations in composer.json, pass, and so do the 24 fail-closed tests. |

The decision covers the commits after that revision as well: they add 17 corrections of documents in the reviewer's own words and this record,
and change nothing else.

This review did not repeat the complete test suite, static analysis or mutation testing, and nothing was sent through a real mail server or to a public endpoint. A recipient can get a notification twice when the answer of a server is lost; the README names the cases. An exception of the application's own code leaves `notify()`, and the results of the channels that already sent are lost with it. A webhook that is tried again through `notify()` starts at its first attempt.
