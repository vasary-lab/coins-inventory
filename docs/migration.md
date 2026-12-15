# Migration from the reference project

Reference: `kruu-monolith-concept`. This is a staged migration: infrastructure and engineering rules first,
application source and module extraction afterwards.

## Infrastructure stage

- Make is the entry point for containers, Composer, console, style, architecture, static analysis and tests.
  `make qa` starts the environment before its sequential, fail-fast gate. Existing images are reused;
  Compose may build a missing image. Dependency installation remains in `make init`.
- Docker lives in `.docker/`; Compose and Symfony env files are separate. Rootless Podman has an explicit
  override. Development and production share runtime settings; production uses a non-root user and a COPY
  allowlist. Production/preview workflows now build the correct Dockerfile target.
- PHP is aligned to the compatible 8.5 branch. The previous PHP 8.6 image could not install the locked
  `malkusch/lock` dependency. PHP, Composer, FrankenPHP and Xdebug versions are pinned; package versions
  in Composer's lock were not upgraded during this stage.
- QA configs live in `qa/`, PHPUnit config in `tests/phpunit.dist.xml`, caches in `var/cache`.
  Until the 2026-12-15 alignment the PHPCS ruleset held only part of the reference rules; it now matches the
  reference, minus exclusions for Pest, browser tests and Form DTOs, which do not exist here.
- All five custom sniffs (including `Commenting.MultiLineDocComment`) and their regression tests match the
  reference sources. Tests differ only in the `Tests` namespace.
- PHPStan uses level max, checked exception reporting and the warmed test container. Architecture rules
  inspect the existing layers rather than empty target module directories.
- The Makefile follows the reference: `[OK]/[FAIL]` gate steps, one target per tool (`deptrac`, `arch`, `stan`),
  argument passthrough (`make test tests/Qa`), `test-cache` before tests and PHPStan, and `coverage` with the
  reference threshold of 75 % (`qa/coverage-threshold.php`). `test-db` replaces the reference's `test-schema`:
  storage is Redis, there are no migrations.
- Tests use Redis database 1 on the development server; the separate `coin-db-test` service is gone. The
  database number moved into Predis connection parameters: as a client option, which is where `database: 0`
  had been, Predis ignores it. Tests clean up with FLUSHDB instead of FLUSHALL (two lines in
  `tests/Feature/InventoryFeatureTest.php` and `src/Infrastructure/Test/TestCase.php`, the only source edits of
  this stage), and `tests/Architecture/RedisIsolationTest.php` guards both. Make passes `REDIS_PASSWORD` to
  test commands as `DB_PASSWORD`, because the test environment does not read `.env.local`.
- `tests/Architecture` adds the reference's kernel boot and documentation tests, adapted, and the Redis
  isolation test. PHPArkitect also keeps Predis and Guzzle out of Domain and Application.
- CI and the optional CaptainHook pre-commit hook use `make qa`. Editor settings and local agent rules
  are recorded. README/docs describe current behavior separately from the target architecture.
- Apart from the FLUSHDB change, existing source and application-test PHP files are untouched by this
  stage. Existing changes that were already in the working tree are preserved.

## Verification of the infrastructure stage, 2026-12-15 (before the source stage)

The first run used rootless Podman with `COMPOSE_OVERRIDE=.docker/compose.podman.yaml`:

| Check | Result |
|---|---|
| Development image build | Passed on PHP 8.5.13 |
| Composer validation and install | Passed, including cache-clear script; no package version updates |
| Production image build | Passed locally for the host architecture |
| Production image contents/permissions | UID 10001, writable cache/Caddy state, read-only source; no Composer, Xdebug, tests, QA or local env files |
| Production HTTP health endpoint | HTTP 200 in a temporary container, subsequently removed |
| Symfony/Compose/CI/Deptrac YAML | 18 files passed Symfony YAML lint |

After the QA alignment, run with Docker Compose (`make init`, then each target):

| Check | Result |
|---|---|
| PHPUnit | **122 tests, 380 assertions, passed** (including `tests/Qa` and `tests/Architecture`) |
| Redis isolation | A key in database 0 survived the feature tests, which empty database 1 before and after each test |
| Coverage | **96.90 %** of 678 lines, threshold 75 % |
| PHPArkitect | Passed; 61 classes analyzed |
| PHPCS | **296 errors in 59 files**; 130 fixable by `make cs-fix`. `qa/`, `tests/Qa` and `tests/Architecture` are clean |
| Deptrac | **26 violations**, all Presentation dependencies on Infrastructure |
| PHPStan max | **196 errors** in existing source/application tests; new tests are clean |
| `make qa` | **Fails at Code style**, as intended; later tools were run separately |

The largest PHPCS groups: positional arguments (91), unqualified global functions (58), casts with a space (27),
test methods without `#[Test]` or with a `test` prefix (48), `new Foo()` parentheses (20), `*Interface` names (9)
and missing collection types (15).

This is not a green full-QA result. No baseline, ignored legacy source paths, lowered analysis level or
application auto-fixes were added to manufacture one. Local builds do not validate CI on GitHub, ARM64
builds, branch protection or Kubernetes deployment. Podman's OCI output omits Docker HEALTHCHECK metadata;
the endpoint itself was exercised and the existing Kubernetes HTTP probes remain in place.

Reproduce the remaining reports:

```bash
make cs c="--report=source"
make deptrac
make arch
make test-cache stan
make coverage
make qa
```

## Source stage on 2026-12-15

`src/` was rebuilt as modules after the reference, with the decisions taken for this project:

- Modules **Inventory** (coins, placing, the prepared collection, valuation, profitability) and **Market** (spot prices
  from xaus.com). Inventory reads Market through `Infrastructure/Acl/MarketMetalPrices`. Namespace `App\`, kernel in
  `src/Kernel.php`, DI per module, routes by glob. See [architecture](architecture.md) and [modules](modules/README.md).
- Shared: `Id`, `IdGenerator`, `Money`, `CurrencyMismatch` and the health checks are the reference's classes; Redis is
  checked with Predis instead of a DSN connection.
- Symfony Clock, Uid and Lock replace Carbon, `ramsey/uuid` and `malkusch/lock`; `moneyphp/money` and
  `dg/bypass-finals` are removed. Value objects are concrete classes; the interface-plus-initializer pattern is gone.
- Storage stays Redis with the same keys and JSON format; `CoinDocumentTest` reads a document in the old format.
- `bin/release.php` replaces `scripts/release.php`.

Behaviour that changed on purpose (the valuation fix of 2026-12-15 is in [inventory](modules/inventory.md#reads)):

| Before | Now |
|---|---|
| `PUT /api/inventory` | `POST /api/inventory` |
| Invalid input: 400, `[{field, message}]` | 422 problem+json with `violations` (Symfony `MapRequestPayload`) |
| Placed coin answered with market value `0.00` | The placed coin is read back priced at the market |
| `metal: "Gold"` required by validation | `metal: "gold"` (the stored value); the handler also accepts other cases |
| A UK coin could not be placed (`unitedKingdom` lowercased to an unknown country) | Every `Country` value is accepted; `southAfrica` too |
| A stored price lost its cents when read (`(int)"2862.55" * 100`) | Read exactly |
| MCP tools `coins_inventory_*` | `inventory_list`, `inventory_place`, `inventory_profitability` |
| Console `coin-inventory:restore` | `inventory:restore` |
| Health: empty body, 200/500 | `{"status","checks"}`, 200/503; the path stays `/api/maintenance/health` |
| Serializer converted camelCase to snake_case everywhere | No global name converter; the Redis format is written by `CoinDocument` |

Verification: `make qa` passes — code style, Deptrac, PHPArkitect, test container, PHPStan max, 199 PHPUnit tests,
line coverage 98.64 % (threshold 75 %). Against the running dev app: health 200, `GET /api/inventory` 200, an invalid
`POST` 422, the three MCP tools registered. The production image was not rebuilt in this stage.

## Remaining

1. UI: Twig, AssetMapper, Tailwind (`symfonycasts/tailwind-bundle`), Symfony UX (Stimulus/Turbo are installed;
   Twig/Live Components to add), the layout shell in `src/Presentation/Layout`, screens in each module.
2. Replace Redis with a simple database: a new `CoinRepository` implementation and a one-off migration of the stored
   coins; ports and DTOs stay.
3. `bin/release.php` now sits in `bin/`, which the production image copies whole. Excluding it needs a line in
   `.dockerignore` and `.docker/Dockerfile.dockerignore` — a build change, left to the owner of deployment.
4. The place-coin lock serialises identical requests but does not refuse a duplicate coin; decide whether placing
   should be idempotent.
5. Market prices are cached for an hour on the container's disk and not kept as history.
6. Events, outbox, workers and browser tests come with the first feature that needs them.
