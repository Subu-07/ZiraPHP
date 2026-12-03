<?php

declare(strict_types=1);

namespace ZiraPHP\Tests\Fixtures;

interface GreeterInterface
{
    public function greet(string $name): string;
}
