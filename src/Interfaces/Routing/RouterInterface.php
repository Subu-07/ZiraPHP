<?php

declare(strict_types=1);

namespace ZiraPHP\Interfaces\Routing;

use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use ZiraPHP\Interfaces\Routing\Exception\MethodNotAllowedExceptionInterface;
use ZiraPHP\Interfaces\Routing\Exception\RouteNotFoundExceptionInterface;

/**
 * Path syntax: "/users/{id}" matches one path segment; "/users/{id:\d+}"
 * adds a regex constraint. Routes match in the order they were added.
 */
interface RouterInterface
{
    /** @param list<string>|string $methods */
    public function map(array|string $methods, string $path, mixed $handler): RouteInterface;

    /** GET route; also answers HEAD. */
    public function get(string $path, mixed $handler): RouteInterface;

    public function post(string $path, mixed $handler): RouteInterface;

    public function put(string $path, mixed $handler): RouteInterface;

    public function patch(string $path, mixed $handler): RouteInterface;

    public function delete(string $path, mixed $handler): RouteInterface;

    public function options(string $path, mixed $handler): RouteInterface;

    /** Route for every standard HTTP method. */
    public function any(string $path, mixed $handler): RouteInterface;

    /**
     * Routes added inside $callback get the prefix and middleware.
     *
     * @param callable(RouterInterface): void $callback
     * @param list<MiddlewareInterface|string> $middleware
     */
    public function group(string $prefix, callable $callback, array $middleware = []): void;

    /**
     * @throws RouteNotFoundExceptionInterface No route has this path.
     * @throws MethodNotAllowedExceptionInterface The path exists for other methods.
     */
    public function match(ServerRequestInterface $request): RouteMatchInterface;

    /**
     * Build the path of a named route. Parameters not in the path go to the query string.
     *
     * @param array<string, string|int|float> $parameters
     */
    public function generate(string $name, array $parameters = []): string;

    /** @return list<RouteInterface> */
    public function getRoutes(): array;
}
