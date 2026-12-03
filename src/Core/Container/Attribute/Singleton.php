<?php

declare(strict_types=1);

namespace ZiraPHP\Core\Container\Attribute;

use Attribute;

/** An autowired class marked with this is built once and shared. */
#[Attribute(Attribute::TARGET_CLASS)]
final class Singleton
{
}
