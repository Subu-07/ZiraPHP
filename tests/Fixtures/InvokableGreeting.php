<?php

declare(strict_types=1);

namespace ZiraPHP\Tests\Fixtures;

final class InvokableGreeting
{
    public function __invoke(GreeterInterface $greeter, string $name): string
    {
        return $greeter->greet($name);
    }
}
