# Getting started

## A new application

```shell
mkdir my-app && cd my-app
composer require ziraphp/framework
mkdir public
```

`public/index.php`:

```php
<?php

declare(strict_types=1);

use ZiraPHP\Core\Application;

require dirname(__DIR__) . '/vendor/autoload.php';

$app = new Application(dirname(__DIR__), debug: true);

$app->getRouter()->get('/', fn (): string => 'It works');

$app->run();
```

```shell
php -S localhost:8080 -t public
```

Turn `debug` off in production: unexpected exceptions then answer
`500 Internal Server Error` without details.

## Organising an application with providers

Put bindings and routes in service providers instead of `index.php`:

```php
use ZiraPHP\Interfaces\ApplicationInterface;
use ZiraPHP\Interfaces\Container\ContainerInterface;
use ZiraPHP\Interfaces\Container\ServiceProviderInterface;

final class BlogProvider implements ServiceProviderInterface
{
    public function register(ContainerInterface $container): void
    {
        $container->singleton(PostRepository::class, PdoPostRepository::class);
    }

    public function boot(ApplicationInterface $application): void
    {
        $router = $application->getRouter();
        $router->get('/posts', [PostController::class, 'index'])->name('posts.index');
        $router->get('/posts/{id:\d+}', [PostController::class, 'show'])->name('posts.show');
    }
}

$app->register(BlogProvider::class);
```

`register()` runs immediately; `boot()` runs before the first request, after
every provider has registered.

## Testing an application

`Application` is a PSR-15 request handler, so tests need no web server:

```php
$response = $app->handle(new Nyholm\Psr7\ServerRequest('GET', '/posts/1'));
self::assertSame(200, $response->getStatusCode());
```
