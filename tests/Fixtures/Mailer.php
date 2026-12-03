<?php

declare(strict_types=1);

namespace ZiraPHP\Tests\Fixtures;

final class Mailer
{
    public function __construct(
        public readonly GreeterInterface $greeter,
        public readonly string $from = 'noreply@example.test',
    ) {
    }
}
