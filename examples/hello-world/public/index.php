<?php

/**
 * Run with:  php -S localhost:8080 -t examples/hello-world/public
 */

declare(strict_types=1);

use Psr\Http\Message\ServerRequestInterface;
use ZiraPHP\Core\Application;
use ZiraPHP\Core\Http\Exception\HttpException;
use ZiraPHP\Interfaces\Routing\RouterInterface;

require dirname(__DIR__, 3) . '/vendor/autoload.php';

$app = new Application(dirname(__DIR__), debug: true);
$router = $app->getRouter();

$router->get('/', static fn (): string => '<h1>Hello from ZiraPHP</h1><p>Try <a href="/hello/you">/hello/you</a>.</p>');

$router->get('/hello/{name}', static fn (string $name): array => ['message' => "Hello, {$name}!"])
    ->name('hello');

$router->group('/api', static function (RouterInterface $router): void {
    $router->get('/echo', static fn (ServerRequestInterface $request): array => $request->getQueryParams());
    $router->get('/teapot', static function (): never {
        throw new HttpException(418, "I'm a teapot");
    });
});

$app->run();
