<?php

declare(strict_types=1);

namespace ZiraPHP\Tests\Fixtures;

use ZiraPHP\Core\Container\Attribute\Singleton;

#[Singleton]
final class SharedClock
{
}
