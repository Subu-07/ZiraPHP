# Roadmap

## Phase 1 — Quantum Genesis (core)

- [x] Composer layout: `src/Core`, `src/Interfaces`, `src/Components`, `tests`, `docs`, `examples`
- [x] PSR-4, PSR-7, PSR-11, PSR-14, PSR-15 support
- [x] Core interfaces: application, container, router, events, data store, stream
- [x] Attribute-aware DI container, event dispatcher, application bootstrap, router
- [x] Tooling: PHPUnit, PHPStan level 9, Psalm, PHP-CS-Fixer, PHP_CodeSniffer (PSR-12)
- [x] CI on every push; release workflow with Packagist notification
- [x] README, CONTRIBUTING, ARCHITECTURE
- [ ] Measured 100% coverage of `src/Core` and `src/Interfaces` (needs PCOV/Xdebug in CI run)
- [ ] Documentation site (VuePress or Docusaurus)
- [ ] First tagged release `v0.1.0` on Packagist
- [ ] Raise the minimum PHP version to 8.3 (started on 8.2 for the current toolchain)

## Phase 2 — Synthweave Dynamics (components and DX)

Planned components, each its own Composer package:
`router` (attribute routes, caching), `console`, `orm` (PDO data stores, query
builder, migrations), `templating`, `service-provider` (auto-discovery),
`security-basic` (CSRF, hashing, input sanitising). Plus scaffolding, a debug
bar, Monolog logging and error pages.

Several of these start from code already proven in ZiraOne's `Core/`
(console commands, queue, cache, workflow, localization, observability).

## Phase 3 — Cognitive Infusion (advanced and AI-native)

`queue`, `cache`, `security-advanced`, `mail`, `filesystem`, `ai-bridge`,
`prompt-engine`, `vectordb-adapter`, `eventsourcing`, `observability`
(OpenTelemetry); benchmarks, LTS policy and the 1.0 migration guide.
