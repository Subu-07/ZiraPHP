<?php

declare(strict_types=1);

namespace ZiraPHP\Interfaces\Routing;

interface RouteMatchInterface
{
    public function getRoute(): RouteInterface;

    /** @return array<string, string> Decoded path parameters by name. */
    public function getParameters(): array;
}
