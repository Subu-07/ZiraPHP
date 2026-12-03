<?php

declare(strict_types=1);

namespace ZiraPHP\Interfaces\Routing\Exception;

use Throwable;

interface MethodNotAllowedExceptionInterface extends Throwable
{
    /** @return list<string> */
    public function getAllowedMethods(): array;
}
