# Code style and QA

Run `make init` once to install dependencies. `make qa` starts the environment automatically, then runs
these checks sequentially and stops on failure. It reuses existing images (Compose may build a missing
image) and does not install dependencies or rewrite code.

| Step | Target | Config | Purpose |
|---|---|---|---|
| Stylesheet | `make tailwind` | `assets/styles/app.css` | Builds the Tailwind stylesheet the pages and their tests need |
| Code style | `make cs` | `qa/phpcs.xml.dist` | The reference ruleset: PSR-12, Slevomat, Generic/Squiz and five `Kruu` sniffs; includes `qa/` itself |
| Module coupling | `make deptrac` | `qa/deptrac.yaml` | Dependencies between the current layers |
| Layers | `make arch` | `qa/phparkitect.php` | Inner layers free of framework, Redis and HTTP client types |
| Container | `make test-cache` | — | Rebuilds the test container that PHPStan and PHPUnit use |
| Static analysis | `make stan` | `qa/phpstan.dist.neon` | Types and exception contracts using the test container |
| Tests | `make test` | `tests/phpunit.dist.xml` | All PHPUnit tests, run with Xdebug coverage |
| Coverage | `make coverage` | `qa/coverage-threshold.php` | Line coverage of `src/` at least `COVERAGE_MIN` (75) |

Each step prints `[OK]` or `[FAIL]`; a failing step prints the tool's full output and stops the gate.
Before the gate, `make test-db` runs `make up` and waits for Redis (see [testing](testing.md#redis)). PHPStan uses
`var/cache/test/App_KernelTestDebugContainer.xml` so test-only services are known.
Caches live in `var/cache/`. Run tools through Make because their configs are outside the root.
CI and optional CaptainHook hooks use this same gate. Do not add a baseline, exclude source paths or lower
PHPStan's level just to make the migration green. Existing code violations remain visible until refactored.

## Conventions

- PSR-12; `declare(strict_types=1);` after a blank line following `<?php`.
- Maximum 160 characters per line.
- Native types and precise PHPDoc collection types, e.g. `list<string>` and `array<string, int>`, never
  `string[]`; `?Foo` rather than `Foo|null`, null last.
- Sorted imports; no unused imports, aliases or grouped imports.
- The global namespace is written out: `new \DateTimeImmutable()`, `\sprintf()`, `\PHP_EOL`; never
  `use DateTimeImmutable;`.
- Classes are `final` or `abstract`, members in a fixed order: constants, properties, constructor, static
  constructors, magic methods, then public, protected and private methods. No public properties outside tests.
- No `Exception`/`Interface`/`Abstract`/`Trait` suffixes: the name says what the thing is.
- One blank line before `return`/`throw`/`yield`/`continue`/`break` and around blocks, none at block edges.
- Early exit instead of `else`; no assignments in conditions; `new Foo` without parentheses.
- No unused variables or parameters' default values, no useless variables, no dead catches, no debug helpers
  (`var_dump`, `print_r`, `dump`, `dd`, `eval`).
- Strict Yoda comparisons: `null === $value`; use `===` / `!==`, never `==` / `!=`.
- Casts have no following space: `(int)$value`.
- Constructor property promotion, `::class`, static closures when `$this` is unused, `??` and `??=`.
- Trailing commas in multiline arrays, calls, parameter lists and closure captures.
- No empty comments or `@author`, `@package`, `@created`, `@version` annotations.
- Doc comments on declarations (classes, functions, methods, constants, properties) span several lines;
  `@throws` annotations are sorted. One attribute per line, after the doc comment.

Calls with two or more arguments name each argument, including constructors and attributes:

```php
new Money(amount: 100, currency: 'EUR');
$this->repository->find(id: $id, lock: true);
```

Exceptions: PHP built-in functions, unpacking, variable calls and PHPUnit `assert*`.
The reference exemptions for Pest DSL calls (`test`, `it`, `describe`, `dataset`) are also retained and
covered by sniff tests; this does not install a Pest runner. PHPUnit assertions
are always positional (`self::assertSame($expected, $actual)`) because their parameter names are not part
of the library contract. Symfony assertions use named arguments for 2+ parameters. Prefer a typed list
over a variadic parameter in project APIs. Explain any unavoidable third-party variadic suppression locally.

Document every checked exception with `@throws`, including exceptions propagated by calls. Interfaces
declare what implementations may throw. PHPStan checks missing and overly broad declarations; only `Error`
is unchecked by default. Test/TestCase classes are exempt from missing-throws checks; fixtures are not.

Method chains stay on one line or split every `->` onto its own line:

```php
$this
    ->callOne()
    ->callTwo();
```

PHPUnit methods use `#[Test]` without a `test` prefix, and `#[DataProvider('cases')]` rather than annotations.

## Custom sniffs and editing

The five reference sniffs retain the `Kruu` standard name in `qa/PhpCs/Kruu` and match the reference sources:
`Commenting.MultiLineDocComment`, `Formatting.MethodChainSplit`, `Functions.RequireNamedArguments`,
`Namespaces.FullyQualifiedGlobalClasses`, `Testing.TestAttributes`.
Tests in `tests/Qa` verify detection and auto-fixing. Run them with `make test tests/Qa`.

`make cs` checks and `make cs-fix` applies available fixes. The latter can modify source and tests throughout
the project: use it only in a code-change stage. PHPCBF exit 1 means files were fixed; other failures propagate.
For a short migration report, use `make cs c="--report=summary"`.

Configure the IDE explicitly with `qa/phpcs.xml.dist`, `qa/phpstan.dist.neon` and `tests/phpunit.dist.xml`.
Make/CI always use these committed configs; ignored personal config files are for explicit IDE/manual use.
