<?php

declare(strict_types=1);

namespace ZiraPHP\Core\Routing;

use InvalidArgumentException;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use ZiraPHP\Core\Routing\Exception\MethodNotAllowedException;
use ZiraPHP\Core\Routing\Exception\RouteNotFoundException;
use ZiraPHP\Interfaces\Routing\RouteMatchInterface;
use ZiraPHP\Interfaces\Routing\RouterInterface;

final class Router implements RouterInterface
{
    private const ALL_METHODS = ['GET', 'HEAD', 'POST', 'PUT', 'PATCH', 'DELETE', 'OPTIONS'];

    /** @var list<Route> */
    private array $routes = [];

    private string $prefix = '';

    /** @var list<MiddlewareInterface|string> */
    private array $groupMiddleware = [];

    public function map(array|string $methods, string $path, mixed $handler): Route
    {
        $route = new Route(
            is_string($methods) ? [$methods] : $methods,
            $this->prefix . '/' . ltrim($path, '/'),
            $handler,
            $this->groupMiddleware,
        );
        $this->routes[] = $route;

        return $route;
    }

    public function get(string $path, mixed $handler): Route
    {
        return $this->map('GET', $path, $handler);
    }

    public function post(string $path, mixed $handler): Route
    {
        return $this->map('POST', $path, $handler);
    }

    public function put(string $path, mixed $handler): Route
    {
        return $this->map('PUT', $path, $handler);
    }

    public function patch(string $path, mixed $handler): Route
    {
        return $this->map('PATCH', $path, $handler);
    }

    public function delete(string $path, mixed $handler): Route
    {
        return $this->map('DELETE', $path, $handler);
    }

    public function options(string $path, mixed $handler): Route
    {
        return $this->map('OPTIONS', $path, $handler);
    }

    public function any(string $path, mixed $handler): Route
    {
        return $this->map(self::ALL_METHODS, $path, $handler);
    }

    public function group(string $prefix, callable $callback, array $middleware = []): void
    {
        $previousPrefix = $this->prefix;
        $previousMiddleware = $this->groupMiddleware;

        $this->prefix = rtrim($previousPrefix . '/' . trim($prefix, '/'), '/');
        $this->groupMiddleware = [...$previousMiddleware, ...$middleware];

        try {
            $callback($this);
        } finally {
            $this->prefix = $previousPrefix;
            $this->groupMiddleware = $previousMiddleware;
        }
    }

    public function match(ServerRequestInterface $request): RouteMatchInterface
    {
        $method = strtoupper($request->getMethod());
        $path = Route::normalizePath($request->getUri()->getPath());

        $allowed = [];
        foreach ($this->routes as $route) {
            $parameters = $route->matchPath($path);
            if ($parameters === null) {
                continue;
            }
            if ($route->allowsMethod($method)) {
                return new RouteMatch($route, $parameters);
            }
            array_push($allowed, ...$route->getMethods());
        }

        if ($allowed === []) {
            throw new RouteNotFoundException($method, $path);
        }
        if (in_array('GET', $allowed, true)) {
            $allowed[] = 'HEAD';
        }

        throw new MethodNotAllowedException($method, $path, array_values(array_unique($allowed)));
    }

    public function generate(string $name, array $parameters = []): string
    {
        foreach ($this->routes as $route) {
            if ($route->getName() === $name) {
                return $route->generatePath($parameters);
            }
        }

        throw new InvalidArgumentException(sprintf('No route is named "%s".', $name));
    }

    public function getRoutes(): array
    {
        return $this->routes;
    }
}
