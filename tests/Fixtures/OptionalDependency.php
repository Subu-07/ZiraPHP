<?php

declare(strict_types=1);

namespace ZiraPHP\Tests\Fixtures;

final class OptionalDependency
{
    public function __construct(public readonly ?GreeterInterface $greeter)
    {
    }
}
