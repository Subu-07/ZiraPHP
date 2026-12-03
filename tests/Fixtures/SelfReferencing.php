<?php

declare(strict_types=1);

namespace ZiraPHP\Tests\Fixtures;

final class SelfReferencing
{
    public function __construct(public readonly ?self $parent = null)
    {
    }
}
