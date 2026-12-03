<?php

declare(strict_types=1);

namespace ZiraPHP\Core\Http;

use Psr\Container\ContainerInterface;
use Psr\Http\Server\MiddlewareInterface;

/** Turns middleware ids into lazily resolved middleware. */
final class MiddlewareResolver
{
    public function __construct(private readonly ContainerInterface $container)
    {
    }

    public function resolve(MiddlewareInterface|string $middleware): MiddlewareInterface
    {
        return $middleware instanceof MiddlewareInterface
            ? $middleware
            : new LazyMiddleware($this->container, $middleware);
    }

    /**
     * @param iterable<MiddlewareInterface|string> $middleware
     * @return list<MiddlewareInterface>
     */
    public function resolveAll(iterable $middleware): array
    {
        $resolved = [];
        foreach ($middleware as $item) {
            $resolved[] = $this->resolve($item);
        }

        return $resolved;
    }
}
