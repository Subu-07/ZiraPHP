<?php

declare(strict_types=1);

namespace ZiraPHP\Core\Container\Exception;

use Psr\Container\NotFoundExceptionInterface;

final class NotFoundException extends ContainerException implements NotFoundExceptionInterface
{
    public static function forId(string $id): self
    {
        return new self(sprintf('No container entry or class found for "%s".', $id));
    }
}
