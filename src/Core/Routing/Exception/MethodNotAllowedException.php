<?php

declare(strict_types=1);

namespace ZiraPHP\Core\Routing\Exception;

use RuntimeException;
use ZiraPHP\Interfaces\Routing\Exception\MethodNotAllowedExceptionInterface;

final class MethodNotAllowedException extends RuntimeException implements MethodNotAllowedExceptionInterface
{
    /** @param list<string> $allowedMethods */
    public function __construct(string $method, string $path, private readonly array $allowedMethods)
    {
        parent::__construct(sprintf(
            '%s is not allowed for %s; allowed: %s.',
            $method,
            $path,
            implode(', ', $allowedMethods),
        ));
    }

    public function getAllowedMethods(): array
    {
        return $this->allowedMethods;
    }
}
