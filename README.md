# Coin Inventory

Investment coin inventory service: HTTP API, MCP tools, Redis storage and XAUS market valuations.
Symfony 8.2, FrankenPHP (PHP 8.5 in the current Docker image), PHPUnit 13.
PHP and Composer commands run inside containers; the host needs Make and Docker Compose.

The infrastructure, engineering rules and module layout follow `kruu-monolith-concept`: modules Inventory and
Market in `src/Modules`, see [architecture](docs/architecture.md) and [project structure](docs/project-structure.md).

## Local development

```bash
make init                         # create local env files, build, install dependencies, start
make console c="about"
make qa                           # start the environment and run the full quality gate
```

The API listens at `http://localhost:8080` by default. Edit `.env.infrastructure.local` for ports and
`.env.local` for Symfony settings. Keep `DB_PASSWORD` and `REDIS_PASSWORD` consistent.
Templates live in `.docker/`; local env files are ignored by Git.
For rootless Podman, use the [Podman override](docs/local-development.md#rootless-podman).

| Command | Purpose |
|---|---|
| `make up` / `make down` | Start / stop development containers without deleting the data volume |
| `make build` / `make restart` | Rebuild / restart the environment |
| `make sh` | Interactive shell in the app container |
| `make console about` / `make composer install` | Symfony console / Composer; flags through `c="…"` |
| `make qa` | PHPCS → Deptrac → PHPArkitect → test container → PHPStan max → PHPUnit → coverage threshold |
| `make cs` / `make cs-fix` | Check / fix code style |
| `make deptrac` / `make arch` / `make stan` | Layer coupling / layer rules / PHPStan, one tool each |
| `make test tests/Qa` / `make test c="--filter SomeTest"` | PHPUnit on Redis database 1 of the development server |
| `make coverage` | Line coverage report, fails below `COVERAGE_MIN` (75) |
| `make image IMAGE=… TAG=…` | Build the production image |
| `make help` | All available commands |

`make qa` starts the development environment and waits for Redis before checking. It reuses existing images
(Compose may build a missing image) and stops at the first failing check. Run `make init` once to install dependencies.
See [migration status](docs/migration.md) for what is left.

## Interfaces

- UI: `http://localhost:8080/` — the collection (Twig, Tailwind, Symfony UX; Russian by default), after signing in
  with Authentik as a member of `OIDC_ALLOWED_GROUP`.
- Locally, without Authentik: `http://localhost:8080/dev/login` (dev environment only).
- The API and `/_mcp` need `Authorization: Bearer <API_KEY>`; `/api/maintenance/health` is open.
- Inventory: `GET /api/inventory`, `POST /api/inventory`, `GET|PUT|DELETE /api/inventory/{id}` (ETag/If-Match with
  the coin's version; 412 when outdated, 422 problem+json on invalid input).
- Profitability: `GET /api/inventory/profitability`.
- Health: `GET /api/maintenance/health` — `{"status": "ok", "checks": {"redis": "ok"}}`, 503 when Redis is down.
- MCP HTTP endpoint: `/_mcp`.
- MCP tools: `inventory_list`, `inventory_place`, `inventory_update`, `inventory_remove`, `inventory_profitability`.
- Console: `make console inventory:restore` replaces the inventory with the prepared collection.

Details per module: [docs/modules](docs/modules/README.md).

```bash
make console c="mcp:server"         # STDIO server; make uses non-TTY exec
make console c="debug:mcp"
```

## Documentation

Start at [docs/README.md](docs/README.md): architecture, structure, module rules, local development,
code style, testing, deployment and the migration checklist.
Agent instructions live in [AGENTS.md](AGENTS.md). Update affected documentation with every change.
Release history remains in [docs/CHANGELOG.md](docs/CHANGELOG.md).
