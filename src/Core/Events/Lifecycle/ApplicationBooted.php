<?php

declare(strict_types=1);

namespace ZiraPHP\Core\Events\Lifecycle;

use ZiraPHP\Interfaces\ApplicationInterface;

/** Dispatched once, after every provider has booted. */
final class ApplicationBooted
{
    public function __construct(public readonly ApplicationInterface $application)
    {
    }
}
