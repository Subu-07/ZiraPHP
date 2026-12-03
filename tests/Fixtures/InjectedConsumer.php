<?php

declare(strict_types=1);

namespace ZiraPHP\Tests\Fixtures;

use ZiraPHP\Core\Container\Attribute\Inject;

final class InjectedConsumer
{
    public function __construct(#[Inject('config.app_name')] public readonly string $appName)
    {
    }
}
