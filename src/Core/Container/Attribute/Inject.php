<?php

declare(strict_types=1);

namespace ZiraPHP\Core\Container\Attribute;

use Attribute;

/** Fill a parameter from a specific container id instead of its type. */
#[Attribute(Attribute::TARGET_PARAMETER)]
final class Inject
{
    public function __construct(public readonly string $id)
    {
    }
}
