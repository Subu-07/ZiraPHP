<?php

declare(strict_types=1);

namespace ZiraPHP\Tests\Fixtures;

final class FriendlyGreeter implements GreeterInterface
{
    public function greet(string $name): string
    {
        return "Hello, {$name}!";
    }
}
