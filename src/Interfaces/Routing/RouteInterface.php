<?php

declare(strict_types=1);

namespace ZiraPHP\Interfaces\Routing;

use Psr\Http\Server\MiddlewareInterface;

interface RouteInterface
{
    /** @return list<string> Upper-case HTTP methods. */
    public function getMethods(): array;

    /** Path pattern, e.g. "/users/{id:\d+}". */
    public function getPath(): string;

    public function getHandler(): mixed;

    /** @return list<MiddlewareInterface|string> */
    public function getMiddleware(): array;

    public function getName(): ?string;

    public function name(string $name): static;

    public function middleware(MiddlewareInterface|string ...$middleware): static;
}
