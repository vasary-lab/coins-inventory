# Architecture

A modular monolith after `kruu-monolith-concept`: business modules under `src/Modules`, a tiny `src/Shared`, and
`src/Presentation` as the application shell. Storage is Redis through Predis; there is no messaging.

| Module | Owns | Article |
|---|---|---|
| Identity | Sign-in with Authentik, the session, the API key | [identity](modules/identity.md) |
| Inventory | The coin collection, its valuation and profitability | [inventory](modules/inventory.md) |
| Market | Precious-metal prices, today's and historical, from providers (xaus.com) | [market](modules/market.md) |

## Inside a module

Dependencies point inward: Presentation and Infrastructure → Application → Domain.

- **Domain** is plain PHP: no Symfony, Doctrine, PSR, Predis, Guzzle or other mechanism (`qa/phparkitect.php`).
- **Application** holds commands and handlers, the module's ports (`Application/Port`: what it needs from outside,
  in its own words) and query implementations composed from ports. It depends on abstractions only; PSR interfaces
  are allowed, mechanisms are not.
- **Infrastructure** implements repositories, ports and external clients, and holds the module's DI config
  (`Infrastructure/Symfony/services.yaml`, imported by `src/Kernel.php`).
- **Presentation** holds the module's controllers (routes `<module>_…`), console commands (`<module>:…`) and MCP
  tools. It calls handlers and query interfaces, never concrete persistence.
- **Contracts** holds what other modules and the shell may read: query interfaces and DTOs.

Handlers are called directly: commands are synchronous and there is no command bus. Reads return DTOs through
`Contracts/Query` interfaces (CQRS); they need not reconstruct aggregates.

## Between modules

1. A module names no class of another module. The one exception is its `Infrastructure/Acl`: adapters that
   implement the module's own ports by reading the other module's `Contracts`. They are the whole surface to rewrite
   when a module leaves. Inventory → Market works this way (`Infrastructure/Acl/MarketMetalPrices`).
2. Each module owns its storage: no reads of another module's Redis keys.
3. `src/Presentation` may use `Shared` only (`qa/deptrac.yaml`, layer `Composition`): today the health probe.
   A screen belongs to the module that owns it.
4. The language of the interface (`ru` by default, `en`) is the visitor's choice, kept in the cookie `coins_locale` for a
   year: `/locale/{locale}?next=/path` (`src/Presentation/Layout/SwitchLocaleController`) sets it and goes back to a path of
   this site only, `LocaleListener` puts it on the request before the translator and the number and date formatters read
   it. The switch is in the header, for visitors who are not signed in too. `/api` and `/_mcp` ignore the cookie and always
   answer in English (so do the messages of `mcp:server`, `McpLocaleListener`): they are for programs.
5. Shared holds what at least two modules need and no single module's logic: `Id`, `IdGenerator`, `Money`,
   `CurrencyMismatch`, `Karat`, `Version` with `ConcurrencyConflict` (optimistic locking), the UUID v7 generator, the
   Redis session handler and the health checks.

Asynchronous integration — versioned JSON events, an outbox, Messenger workers, inbound classes — is how the
reference connects modules that must not call each other. It is added with the first feature that needs it, not
before. Do not add Doctrine ORM, orm-pack, webapp-pack or maker-bundle. Redis is expected to give way to a simple
database; the change stays inside each module's `Infrastructure/Persistence`.

## Keeping rules executable

Deptrac gives each module a layer, a `Contracts` layer and, when it reads another module, an `Acl` layer
(`qa/deptrac.yaml`). PHPArkitect keeps Domain and Application free of mechanisms and of outer layers, and Contracts
free of module internals (`qa/phparkitect.php`). `tests/Architecture` boots the kernel, guards Redis isolation and
checks the documentation. See [adding a module](adding-a-module.md).
