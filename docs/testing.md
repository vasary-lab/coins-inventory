# Testing

```bash
make test                              # all PHPUnit tests
make test tests/Qa                     # a path: custom sniff regression tests
make test c="--filter CoinRepository"  # a subset by name; flags always go through c="…"
make coverage                          # line coverage of src/: HTML in var/coverage/html, fails below COVERAGE_MIN
make qa                                # tests with coverage plus code style, architecture and PHPStan
```

`make test`, `make coverage` and `make qa` first run `make test-db` (`make up`, then wait until Redis answers)
and `make test-cache`, which rebuilds the test container. Symfony never checks a non-debug test container for
staleness and PHPStan reads the debug one, so both are rebuilt before every run.

## Redis

Tests use the development Redis server (`coin-db`) and logical database 1; development data lives in
database 0. `config/services_test.yaml` sets `database: 1` among the Predis **connection** parameters: Predis
ignores `database` when it is passed as a client option.

Tests clean up with `flushDb()`, which empties only the selected database. `flushAll()` would also empty
database 0 with the development data. `tests/Architecture/RedisIsolationTest.php` fails if `src/` or `tests/`
contain it, and asks the server (`CLIENT INFO`) whether the test client really is in database 1.

The test environment reads `.env.test`, not `.env.local`. `.env.test` holds the non-secret connection settings
(`DB_HOST`, `DB_PORT`, `DB_USER`). The password is not committed: Make reads `REDIS_PASSWORD` from
`.env.infrastructure.local` and passes it to the test command as `DB_PASSWORD`.

## Configuration

PHPUnit uses `tests/phpunit.dist.xml`, `APP_ENV=test`, `APP_DEBUG=1` and `tests/bootstrap.php`. All tests under
`tests/` form one suite. Notices, warnings, deprecations, risky tests and PHPUnit deprecations fail the run.
No final class is mocked: tests use small fakes in each module's `Fixture/` (as the reference does).
The kernel is excluded from coverage: `tests/Architecture/KernelBootTest.php` proves that it boots.
`COVERAGE_MIN` defaults to 75, as in the reference; `qa/coverage-threshold.php` reads the Clover report.

| Location | Contains |
|---|---|
| `tests/Modules/<Module>/` | Tests of a module, mirroring `src/`; fakes and fixtures in `Fixture/` |
| `tests/Shared/` | Tests of `src/Shared`; `Integration/RedisWebTestCase.php`, the base of every Redis-backed test |
| `tests/Presentation/` | The health probe |
| `tests/Architecture` | Kernel boot, Redis isolation, documentation (paths and classes in `AGENTS.md`, links in docs, an article per module) |
| `tests/Qa` | Custom-sniff regression tests, identical to the reference |

What to test:

- **Domain** and **handlers** — plain unit tests with in-memory fakes (`InMemoryCoinRepository`, `FixedMetalPrices`,
  `RecordingMutex`, `FixedIdGenerator`), no kernel.
- **Persistence** — against Redis database 1: save → read → compare, and the stored format
  (`CoinDocumentTest` holds a document as it was stored before the migration).
- **Adapters across modules** — through the real container up to the HTTP client (`MarketMetalPricesTest`).
- **Interfaces** — HTTP, MCP and console through the container (`InventoryApiTest`, `InventoryToolsTest`,
  `RestoreInventoryCommandTest`).

XAUS is never called: `config/services_test.yaml` gives the Market module an HTTP client answered by
`tests/Modules/Market/Fixture/XausStub.php`. There is no Pest/browser suite until the UI exists.
