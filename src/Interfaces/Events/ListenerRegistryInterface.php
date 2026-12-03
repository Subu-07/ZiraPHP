<?php

declare(strict_types=1);

namespace ZiraPHP\Interfaces\Events;

/**
 * Registers listeners for PSR-14 events.
 *
 * Dispatching uses Psr\EventDispatcher\EventDispatcherInterface; this
 * interface only covers adding listeners.
 */
interface ListenerRegistryInterface
{
    /**
     * Listen for an event class, or any parent class or interface of it.
     * Higher priority runs first; equal priority runs in registration order.
     *
     * @param string $eventType Class or interface name.
     */
    public function listen(string $eventType, callable $listener, int $priority = 0): void;
}
