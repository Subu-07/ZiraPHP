# Changelog

All notable changes follow [Keep a Changelog](https://keepachangelog.com/en/1.1.0/)
and [Semantic Versioning](https://semver.org/).

## [Unreleased]

## [0.1.1] - 2026-12-07

No code changes. Republishes the 0.1.0 code after the commit history was
rewritten, so Packagist and Composer get the current commit.

## [0.1.0] - 2026-12-03

First public release of the Phase 1 core.

### Added

- Core interfaces: `ApplicationInterface`, `ContainerInterface` (PSR-11),
  `ServiceProviderInterface`, `ListenerRegistryInterface`, `RouterInterface`,
  `RouteInterface`, `RouteMatchInterface`, `DataStoreInterface`, `IO\StreamInterface`.
- Autowiring container with `#[Singleton]` and `#[Inject]` attributes,
  cycle detection and `call()` for controllers and closures.
- PSR-14 event dispatcher with priorities and stoppable events.
- PSR-15 middleware pipeline with lazily resolved middleware.
- Router with constraints, groups, named routes, URL generation, 404/405 handling.
- `Application` bootstrap with service providers and lifecycle events.
- `InMemoryDataStore` reference implementation.
- CI (PHP 8.2–8.4): code style, PHPStan level 9, Psalm level 1, PHPUnit.

[Unreleased]: https://github.com/Subu-07/ZiraPHP/compare/v0.1.1...HEAD
[0.1.1]: https://github.com/Subu-07/ZiraPHP/compare/v0.1.0...v0.1.1
[0.1.0]: https://github.com/Subu-07/ZiraPHP/releases/tag/v0.1.0
