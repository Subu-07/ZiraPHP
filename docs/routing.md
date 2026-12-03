# Routing and middleware

## Routes

```php
$router = $app->getRouter();

$router->get('/', HomeController::class);                    // RequestHandlerInterface class
$router->get('/posts/{id:\d+}', [PostController::class, 'show'])->name('posts.show');
$router->post('/posts', [PostController::class, 'store']);
$router->map(['PUT', 'PATCH'], '/posts/{id:\d+}', [PostController::class, 'update']);
$router->any('/webhook', WebhookHandler::class);
```

- `{name}` matches one path segment; `{name:regex}` adds a constraint, e.g.
  `{year:\d{4}}`.
- Routes match in the order they were added, so put `/posts/new` before
  `/posts/{slug}`.
- GET routes also answer HEAD.
- Trailing slashes are ignored.
- A path with no matching route gives 404; a path matched only for other
  methods gives 405 with an `Allow` header.

## Handlers

A handler is a PSR-15 `RequestHandlerInterface` (class name or instance), a
closure, `[Class::class, 'method']`, `'Class::method'` or an invokable class
name. Callables receive:

- path parameters by name (`int $id` receives `"7"` as `7`),
- the request for any parameter typed `ServerRequestInterface`,
- anything else from the container.

Return a PSR-7 response, a string (HTML), an array or `JsonSerializable`
(JSON), or `null` (204). To answer with an error, throw
`ZiraPHP\Core\Http\Exception\HttpException`:

```php
throw new HttpException(403, 'Forbidden');
```

Path parameters and the `RouteMatchInterface` are also request attributes:
`$request->getAttribute('id')`.

## URL generation

```php
$router->generate('posts.show', ['id' => 7, 'tab' => 'comments']);
// "/posts/7?tab=comments"
```

## Groups

```php
$router->group('/admin', function (RouterInterface $router): void {
    $router->get('/', [AdminController::class, 'index']);
    $router->group('/users', function (RouterInterface $router): void {
        $router->get('/{id:\d+}', [AdminUserController::class, 'show']);
    });
}, [AuthMiddleware::class]);
```

## Middleware

Middleware are PSR-15 `MiddlewareInterface` objects or container ids
(resolved when a request first reaches them).

```php
$app->pipe(SessionMiddleware::class);                 // every request
$router->get('/me', [ProfileController::class, 'show'])
    ->middleware(AuthMiddleware::class, new RateLimit(60));
```

Order: global middleware (`pipe()` order), then group middleware (outer group
first), then route middleware, then the handler.
