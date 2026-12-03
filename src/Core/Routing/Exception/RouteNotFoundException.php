<?php

declare(strict_types=1);

namespace ZiraPHP\Core\Routing\Exception;

use RuntimeException;
use ZiraPHP\Interfaces\Routing\Exception\RouteNotFoundExceptionInterface;

final class RouteNotFoundException extends RuntimeException implements RouteNotFoundExceptionInterface
{
    public function __construct(string $method, string $path)
    {
        parent::__construct(sprintf('No route matches %s %s.', $method, $path));
    }
}
