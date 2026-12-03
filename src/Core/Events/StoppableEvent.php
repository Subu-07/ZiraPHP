<?php

declare(strict_types=1);

namespace ZiraPHP\Core\Events;

use Psr\EventDispatcher\StoppableEventInterface;

/** Base class for events a listener can stop from reaching later listeners. */
abstract class StoppableEvent implements StoppableEventInterface
{
    private bool $propagationStopped = false;

    public function stopPropagation(): void
    {
        $this->propagationStopped = true;
    }

    public function isPropagationStopped(): bool
    {
        return $this->propagationStopped;
    }
}
