<?php

declare(strict_types=1);

namespace ZiraPHP\Tests\Fixtures;

use ZiraPHP\Core\Events\StoppableEvent;

final class UserRegistered extends StoppableEvent implements Auditable
{
    /** @var list<string> */
    public array $log = [];
}
