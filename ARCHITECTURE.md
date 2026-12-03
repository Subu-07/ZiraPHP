# Architecture

## Principles

1. **Standards first.** Public seams are PSR interfaces (PSR-7, 11, 14, 15, 17).
   ZiraPHP adds its own interfaces only where no PSR exists (router,
   application, service providers, data store).
2. **Small core.** `src/Core` holds only what every application needs. Anything
   optional (ORM, templating, queues, AI bridges) becomes a component.
3. **Contracts separate from code.** `src/Interfaces` depends on nothing but
   PSR packages, so components can depend on contracts without pulling in the
   implementations.
4. **Replaceable defaults.** `Application` only registers a default service when
   the container has nothing bound under that id.

## Layout

```
src/
  Interfaces/   contracts: ApplicationInterface, Container, Events, Routing,
                Persistence, IO
  Core/         implementations: Application, Container, Events, Http,
                Routing, Persistence
  Components/   future first-party packages; each is split into its own
                Composer package when it stabilises
tests/          PHPUnit tests mirroring src/
docs/           user documentation
examples/       runnable example applications
```

## Request lifecycle

```
Application::run()
  ServerRequestFactory::fromGlobals()            PSR-7 request from $_SERVER etc.
  Application::handle()
    boot()  -> providers boot, ApplicationBooted event (first request only)
    MiddlewarePipeline (global middleware, in pipe() order)
      RouteDispatcher
        Router::match()  -> 404 / 405 as HttpException
        request attributes: RouteMatchInterface + each path parameter
        MiddlewarePipeline (group middleware, then route middleware)
          RouteHandler
            RequestHandlerInterface handler -> handle()
            otherwise Container::call() with path params + request
            Responder::fromValue() turns the return value into a response
    HttpException -> response with its status; other errors -> 500
    RequestHandled event
  ResponseEmitter::emit()                        headers + body (no body for HEAD)
```

## Container resolution

`get($id)` looks in this order:

1. values from `set()`
2. factories from `bind()` / `singleton()` (shared ones are cached)
3. autowiring of any instantiable class (`#[Singleton]` classes are cached)

Constructor and callable parameters are resolved in this order: explicit
parameter by name, `#[Inject('id')]`, explicit parameter by class name, any
explicit parameter object of that type, container entry, default value, `null`
for nullable parameters. Optional class-typed parameters are only filled from
explicit registrations, never autowired, so defaults are respected.

Cycles are detected and reported with the full chain.

## Deliberate limits in 0.x

- No configuration loader. Pass configuration through providers or `set()`.
- No error page rendering or logging; `Application` returns plain-text errors.
  A PSR-3 logger and error middleware are planned for the components phase.
- No route caching or attribute routes yet.
- `IO\StreamInterface` is a framework alias of the PSR-7 stream contract so
  non-HTTP components can produce streams without depending on HTTP names.
