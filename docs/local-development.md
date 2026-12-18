# Local development

## First run

Install Docker with Compose and Make. Project PHP and Composer run inside FrankenPHP; host PHP is not required.

```bash
make init
make console c="about"
make qa
```

`init` copies missing env files from `.docker/`, builds development images, installs the locked Composer
dependencies and starts the app and development Redis. Existing local files are preserved.
The API is at `http://localhost:8080`; Redis is exposed only at `127.0.0.1:6379` for IDE access. If another
project already holds a port, change `HTTP_PORT` or `REDIS_PORT` in `.env.infrastructure.local`.

## Signing in locally

Pages need an Authentik sign-in. For local work there is a shortcut that exists only in the `dev` environment:
open `http://localhost:8080/dev/login` — you are signed in as "Developer" and taken to the collection. In any other
environment the route does not exist (and the controller refuses to run), so nothing of it reaches production.

To look at the collection with your coins: `make console inventory:restore` loads the prepared 16 coins; `make console
inventory:seed` loads about 59 generated real investment coins, as in a preview (both replace what is stored). The API and MCP need the key from `.env.local` (`API_KEY`): `curl -H 'Authorization: Bearer <key>'
http://localhost:8080/api/inventory`. Prices come from the real xaus.com, so the container needs internet access.
The `OIDC_*` values in `.env.local` may stay placeholders; they are only used by `/login`.

## Environment files

| File | Read by | Contents |
|---|---|---|
| `.env` | Symfony | Empty committed stub |
| `.env.local` | Symfony | `APP_ENV`, `APP_SECRET`, `DB_*`, `OIDC_*`, `API_KEY` ([identity](modules/identity.md#configuration)) |
| `.env.infrastructure.local` | Compose | Project name, host ports, `REDIS_PASSWORD`, `SERVER_NAME`, Xdebug settings |
| `.env.test` | Symfony in test mode | Non-secret test defaults and `DB_HOST`/`DB_PORT`/`DB_USER`; Redis database 1 is selected in test DI config |

Templates are `.docker/.env.local.example` and `.docker/.env.infrastructure.example`. The development
password appears in both; keep `DB_PASSWORD` and `REDIS_PASSWORD` equal. Redis uses its default user.
Compose does not load `.env.local` with `env_file` or pass `DB_*` into the app. Symfony reads the bind-mounted
file so edits take effect without recreating the app. Infrastructure changes require `make up`/recreation.
The template uses `SERVER_NAME=:80`; TLS is handled by the ingress in production.

## Daily commands

`make up`, `make down`, `make restart`, `make ps`, `make logs coin-service`, `make sh`.
After Dockerfile/PHP ini changes, run `make build` and `make up`.
Use `make composer c="install"` to install dependencies and `make console c="cache:clear"` for Symfony.
The UI is at `http://localhost:8080/`. Run `make tailwind` after adding Tailwind classes to a template, or keep
`make tailwind-watch` running; `make init`, `make test` and `make qa` build the stylesheet themselves.
The shell target allocates a TTY; other commands use `exec -T` so CI and MCP STDIO work without one.

`make qa`, `make test` and `make coverage` first run `make up`, wait for Redis and rebuild the test container.
Tests use Redis database 1 on the development server and never touch database 0; see [testing](testing.md#redis).
`make console` and `make composer` take their arguments directly (`make console about`); flags need `c="…"`.
Stopped or missing containers are started automatically, before any `exec`. Existing images are reused;
Compose may build a missing image. Dependency installation remains in `make init`; QA does not apply code fixes.
See [code style](code-style.md).
`make down` removes containers/networks but keeps the development Redis volume; do not delete the volume
as part of routine QA. Internal traffic uses the `data` network; app egress uses `edge`.

## Rootless Podman

Docker's base Compose file contains no Podman-only user namespace setting. Rootless Podman needs keep-id
so bind-mounted files are owned by the developer. Use the extra file for every lifecycle command:

```bash
export COMPOSE_OVERRIDE=.docker/compose.podman.yaml
make init
make up
make qa
```

`HOST_UID` and `HOST_GID` are exported by Make. The same override works when the host's `docker` command
is Podman's compatibility wrapper. The override is local-engine behavior, not a production setting.

## Debugging and hooks

`make xdebug-on` / `make xdebug-off` recreate the app with the requested Xdebug mode. The IDE connects on
port 9003 through `host.docker.internal`; set `PHP_IDE_CONFIG` in the infrastructure env file if needed.

CaptainHook is optional and is not installed merely by cloning. If enabled in your environment, its
pre-commit action runs `make qa`; commit messages use Conventional Commits. The CI QA job runs independently
of hook installation. Release tooling is `bin/release.php`; see [deployment](deployment.md).
