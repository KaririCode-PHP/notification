# Contributing

## Gates

```bash
composer install     # from composer.lock: kariricode/email, webhook, exception
kcode init           # install the toolchain pinned in devkit.php into .kcode/
composer check       # cs-check, phpstan (max), psalm (1), complexity, perf-audit, the suites, mutation
composer security    # audit of the runtime and the toolchain, secret scan, fail-closed tests
kcode test --group=fail-closed   # hostile input and faults that must end in a refusal
composer sbom        # CycloneDX 1.5 SBOM
kcode assure --profile=fast   # while working: style, analysis, complexity, loop audit
```

[KaririCode Devkit](https://github.com/KaririCode-PHP/devkit) (`kcode`) installs the tools and runs this repository's configs. Install once, on PHP 8.4, the release that `.github/workflows/ci.yml` pins by version and SHA-256. Mutation testing needs pcov or Xdebug. `kcode assure --plan` prints the controls `devkit.php` selects for `kcode assure`. The suites need no network and no service.

## Code rules (KaririCode Specification 4.11.0)

- **Files.** `declare(strict_types=1)`, one type per file, PSR-4, PER Coding Style.
- **Type docblocks.** Each states the domain role, its preconditions, thread-safety and side effects, a usage example, references and an `@see` link (§17), and one tier of §32.3. The conformance suite checks the markers.
- **Prohibited.** Zero-argument getters, setters, `toArray()`/`fromArray()`, magic methods, static state, inheritance other than an exception's family base, error suppression with `@`.
- **Immutability.** Every class is final and readonly, but `InMemoryChannel`, which keeps the record of a test, and the exceptions.
- **Channels.** A channel reads content through its own interface and a route of its own type, and reports a failed delivery as a result, with whether another attempt can help (ADR-001, ADR-003). A new channel follows both rules.
- **Exceptions.** One final class per code of `NotificationCode`, with a private constructor and one named constructor per rule, which takes no text from its caller (§8.4, ADR-006); a new code takes the next free number of its range (ADR-005). A message never carries a recipient's id or a route. `ExceptionShapeTest` checks the shape.
- **Complexity.** Cyclomatic ≤ 10, cognitive ≤ 15, nesting ≤ 3, parameters ≤ 4 (§13). `tools/complexity-baseline.json` lists accepted breaches with their reasons; it may only shrink.
- **Tests.** Every bug fix ships with a test that fails without it.

## Decisions and releases

- **ADRs** go in `docs/adr/` with Status, Date, and the sections Context, Decision, Consequences, Alternatives Considered and References, in that order.
- **Commits** follow Conventional Commits.
- **Releases** follow Semantic Versioning. Tags should be signed (`git tag -s`).
