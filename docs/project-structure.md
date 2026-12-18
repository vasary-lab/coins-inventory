# Project structure

## Current repository

| Path | Responsibility |
|---|---|
| `.docker/` | Dockerfile, Compose, Podman override, PHP settings and env templates |
| `.github/workflows/` | QA, production/preview image publishing and Helm repository publishing |
| `.deployment/chart/` | Existing Helm chart; `.deployment/repository/` holds generated chart packages |
| `.deployment/argocd/`, `.deployment/argocd/secrets/`, `.deployment/chart/secrets/` | ArgoCD manifests, its SOPS-encrypted GitHub token, and encrypted application secrets |
| `bin/` | Symfony console, PHPUnit and release (`bin/release.php`) entry points |
| `config/` | Framework/DI/routes; test services select Redis database 1 |
| `docs/` | Human documentation, release history and existing project page; `docs/modules/` per module |
| `qa/` | PHPCS, Deptrac, PHPArkitect, PHPStan configs, coverage threshold and custom `PhpCs/CoinInventory` sniffs |
| `src/Kernel.php` | The kernel; imports each module's `Infrastructure/Symfony/*.yaml` |
| `src/Modules/` | Business modules: Inventory, Market (see below) |
| `src/Shared/` | `Id`, `IdGenerator`, `Money`, `CurrencyMismatch`, `Karat`, `Version`, `ConcurrencyConflict`, UUID v7 generator, Redis sessions, health checks, the menu contract (`Presentation/Navigation*`) |
| `src/Presentation/` | The application shell: the health probe, the menu (`Layout/Navigation`) and the language switch (`Layout/Locales`, `LocaleListener`, `SwitchLocaleController`) |
| `templates/` | The global layout: `base.html.twig`, `_navigation.html.twig` |
| `translations/` | `messages.<locale>.yaml` for the shell, `<module>+intl-icu.<locale>.yaml` per module; Russian by default, English as fallback |
| `assets/`, `config/importmap.php` | Stimulus, Turbo, Chart.js and `styles/app.css` (Tailwind) through AssetMapper |
| `docs/modules/` | One article per module |
| `tests/Modules/`, `tests/Shared/`, `tests/Presentation/` | Tests mirroring `src/` |
| `tests/Qa/` | Regression tests imported with the custom sniffs |
| `tests/Architecture/` | Kernel boot, Redis isolation and documentation checks |
| `tests/phpunit.dist.xml` | Committed PHPUnit config; cache is in `var/cache/phpunit` |
| `public/` | Web root |
| `var/`, `vendor/` | Generated cache/logs and dependencies, ignored by Git |
| `.env` | Empty committed Symfony stub |
| `.env.test` | Committed non-secret test defaults |
| `.env.local`, `.env.infrastructure.local` | Untracked local settings |
| `AGENTS.md`, `Makefile` | Agent rules and the command interface |

QA configs have one authoritative home in `qa/`; there is no second root `phpcs.xml`.
`tests/phpunit.xml` is reserved for an untracked personal configuration. Make and CI explicitly use `.dist`.

## src/Modules/&lt;Module&gt;/

| Path | Put here |
|---|---|
| `Domain/` | Aggregates and stateless domain services |
| `Domain/ValueObject/` | Value objects and enums |
| `Domain/Repository/` | Repository and source **interfaces** |
| `Application/Command/` | Commands: plain readonly DTOs (`PlaceCoin`) |
| `Application/Handler/` | Handlers, called directly: there is no bus |
| `Application/Port/` | What the module needs from outside, in its own words |
| `Application/Query/` | Implementations of the module's query interfaces composed from ports |
| `Infrastructure/Persistence/` | Repository implementations (Redis today) |
| `Infrastructure/Acl/` | Adapters implementing `Application/Port/*` over another module's `Contracts` |
| `Infrastructure/Symfony/services.yaml` | The module's DI, loaded automatically |
| `Resources/data/` | Static data files the module reads (JSON), not code |
| `Presentation/Http/` | Controllers; routes named `<module>_…` |
| `Presentation/Console/`, `Presentation/Mcp/` | Console commands (`<module>:…`) and MCP tools |
| `Presentation/Input/`, `Presentation/Json/` | Validated input DTOs and the JSON shape of the module's output |
| `Presentation/Form/` | Page forms: what the browser sent, as typed, and its checks |
| `Presentation/Navigation/` | The module's `NavigationProvider`: its entries in the application menu |
| `Presentation/templates/` | The module's Twig, used as `@<Module>/…` (namespace registered in `config/packages/twig.yaml`) |
| `Contracts/Query/`, `Contracts/Dto/` | Query interfaces others may call, and the DTOs they return |

Namespaces: `App\` is `src/`, `App\Tests\` is `tests/`. `config/services.yaml` registers Shared and
`src/Presentation` only; `config/routes.yaml` loads module controllers by glob; `config/services_test.yaml` is imported
last, so it can replace a module's service (the XAUS HTTP client).
