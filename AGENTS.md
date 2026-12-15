# Project instructions

Symfony 8.2 coin inventory service. PHP and Composer run inside Docker/FrankenPHP.
Engineering reference: `kruu-monolith-concept`; the rules needed here are recorded locally in `docs/`.
Read `docs/architecture.md`, `docs/project-structure.md` and `docs/code-style.md` before PHP changes.
Read `docs/local-development.md` and `docs/deployment.md` before Docker changes.
Update documentation in the same change when behavior or structure changes.

## Layout

`App\` is `src/`: modules in `src/Modules` (Inventory, Market; one article each in `docs/modules/`), primitives in
`src/Shared`, the shell in `src/Presentation`. Time, ids and locks come from Symfony Clock, Uid and Lock.
Redis is expected to be replaced by a simple database later. `docs/migration.md` records what is left.
Preserve existing uncommitted changes. A UI (Twig, AssetMapper, Tailwind, Symfony UX) is the next stage.

## Commands and completion

- `make init` once; `make up` / `make down`; `make sh` for an interactive shell.
- `make console c="…"` and `make composer c="…"`; do not run project PHP/Composer on the host.
- `make qa`, `make test` and `make coverage` start the environment via `test-db: up` and rebuild the test
  container (`make test-cache`) before executing container commands.
- `make qa`: PHPCS, Deptrac, PHPArkitect, test container, PHPStan max, PHPUnit with coverage, coverage
  threshold (`COVERAGE_MIN`, default 75), in order, failing fast.
- `make cs`, `make cs-fix`, `make deptrac`, `make arch`, `make stan`, `make test tests/Qa`,
  `make test c="--filter …"`, `make coverage`.
- Configs are in `qa/` and `tests/phpunit.dist.xml`; always pass them through the Make targets.
- `make qa` must pass before merge. Do not weaken rules, generate a baseline or ignore paths to make it pass;
  a `phpcs:ignore` names the sniff and says why. A failing QA run is not a successful validation.
- CI and the optional CaptainHook pre-commit hook use the same `make qa` command.
- Do not run project-wide auto-fixes during infrastructure-only tasks.

## Architecture

- Dependencies point inward: Infrastructure/Presentation → Application → Domain.
- Domain is framework-free. Application depends on abstractions, not Symfony or persistence mechanisms.
- Presentation calls handlers and `Contracts/Query` interfaces; concrete infrastructure is wired in DI.
- A new module follows `docs/adding-a-module.md`: own data, tiny Shared, CQRS reads, handlers called directly.
- A module names another module's classes only in its `Infrastructure/Acl`, which implements the module's own
  `Application/Port` over the other module's `Contracts`. `src/Presentation` uses Shared only.
- Do not introduce Doctrine ORM, orm-pack, webapp-pack or maker-bundle. Current storage is Redis;
  DBAL, Valinor, Messenger/outbox and workers are future work requiring an actual use case.
- The stored coin format (`src/Modules/Inventory/Infrastructure/Persistence/Redis/CoinDocument.php`) is
  production data: changing it means migrating stored coins.
- `/api/maintenance/health` is fixed by the Kubernetes probes and the image HEALTHCHECK.
- Pages need an Authentik sign-in (member of `OIDC_ALLOWED_GROUP`); `/api/*` and `/_mcp` need `API_KEY`
  (`docs/modules/identity.md`). Secrets come from the environment only.
- Architecture configs must inspect real namespaces; do not replace them with rules matching empty directories.

## Code style

PSR-12 plus Slevomat and the five custom `Kruu` sniffs in `qa/PhpCs`; `qa/phpcs.xml.dist` matches the
reference ruleset. Lines up to 160 characters. `declare(strict_types=1)`, final or abstract classes, a fixed
class member order, Yoda comparisons, `===`/`!==`, early exit instead of `else`, precise array types
(`list<string>`, never `string[]`), sorted imports, constructor property promotion, trailing commas in multiline
lists and `(int)$value` casts. Global classes, functions and constants are fully qualified, never imported.
Doc comments on declarations are multi-line. Calls with two or more arguments use named arguments,
except PHP built-ins, unpacking, variable calls and PHPUnit assertions. PHPUnit `assert*` calls remain
positional; Symfony assertions take named arguments. Document thrown exceptions with `@throws`, including
exceptions from calls; PHPUnit test classes are exempt from missing-throws reporting.
Method chains stay on one line or put every `->` on its own line. PHPUnit methods use `#[Test]`, no `test`
prefix, and `#[DataProvider]` rather than annotations. Custom sniffs have regression tests in `tests/Qa`.

## Environment and tests

- `.env` is an empty committed stub; `.env.local` contains Symfony variables.
- `.env.infrastructure.local` contains Compose settings only. Templates are in `.docker/`.
- Compose does not inject application `DB_*` settings or load `.env.local` with `env_file`.
- `.env.test` contains test-only, non-secret defaults.
- Tests use the development Redis server, logical database 1 (`config/services_test.yaml`); development uses
  database 0. The database number is a Predis connection parameter, not a client option.
- Tests clean up with FLUSHDB only. FLUSHALL empties database 0 too; `tests/Architecture/RedisIsolationTest.php`
  fails on it and checks that the test client is in database 1.
- The test env does not read `.env.local`; Make passes `REDIS_PASSWORD` from `.env.infrastructure.local` as
  `DB_PASSWORD` to test commands.
- All Docker files live in `.docker/`. Keep the production COPY allowlist and exclude secrets, QA, tests,
  deployment files and local state from the build context. Production runs as non-root without dev tools.
- Rootless Podman uses `COMPOSE_OVERRIDE=.docker/compose.podman.yaml`; Docker uses the base file.
