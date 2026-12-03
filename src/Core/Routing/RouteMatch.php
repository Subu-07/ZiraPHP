<?php

declare(strict_types=1);

namespace ZiraPHP\Core\Routing;

use ZiraPHP\Interfaces\Routing\RouteInterface;
use ZiraPHP\Interfaces\Routing\RouteMatchInterface;

final class RouteMatch implements RouteMatchInterface
{
    /** @param array<string, string> $parameters */
    public function __construct(
        private readonly RouteInterface $route,
        private readonly array $parameters,
    ) {
    }

    public function getRoute(): RouteInterface
    {
        return $this->route;
    }

    public function getParameters(): array
    {
        return $this->parameters;
    }
}
