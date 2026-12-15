# Adding a module

1. Define the business capability, the data it owns and its boundaries. If an invariant needs immediate access to
   another module's state, reconsider the boundary first.
2. Create `src/Modules/<Module>/{Domain,Application,Infrastructure,Presentation,Contracts}` — only the layers
   actually needed. Put a concept in `src/Shared` only once a second module needs it.
3. Domain: aggregates, value objects, repository interfaces, plain PHP. Application: commands, handlers, ports,
   query implementations composed from ports.
4. Infrastructure: persistence, external clients, `Acl` adapters, and `Infrastructure/Symfony/services.yaml` with the
   module's DI (loaded automatically by `src/Kernel.php`; exclude Domain, Contracts, commands and ports from
   autoregistration).
5. Presentation: controllers in `Presentation/Http` (routes are loaded by glob from `config/routes.yaml`, names
   prefixed `<module>_`), console commands named `<module>:…`, MCP tools. Screens: templates in
   `Presentation/templates` (add the `@<Module>` path to `config/packages/twig.yaml`), texts in
   `translations/<module>+intl-icu.<locale>.yaml`, menu entries from a `Presentation/Navigation` provider.
6. Contracts: query interfaces and DTOs another module or the shell may read.
7. Reading another module: declare a port in `Application/Port` in your own words, implement it in
   `Infrastructure/Acl` against the other module's `Contracts`.
8. `qa/deptrac.yaml`: add the `<Module>` and `<Module>Contracts` layers (and `<Module>Acl` if it reads another
   module) with their rules. PHPArkitect rules match `App\Modules\*` and need no change.
9. Tests mirror the module in `tests/Modules/<Module>`: unit tests for the domain and handlers (in-memory fakes in
   `Fixture/`), integration tests against Redis database 1 (`tests/Shared/Integration/RedisWebTestCase.php`), and
   HTTP/MCP/console tests for its interfaces.
10. Write `docs/modules/<module>.md` (`tests/Architecture/DocumentationTest.php` requires it), list the module in
    [architecture](architecture.md) and [modules](modules/README.md), and run `make qa`.

Events, an outbox, workers or browser acceptance tests come with the first feature that needs them.
