<?php

declare(strict_types=1);

namespace ZiraPHP\Tests\Fixtures;

final class Variadic
{
    /** @var list<string> */
    public readonly array $items;

    public function __construct(string ...$items)
    {
        $this->items = array_values($items);
    }
}
