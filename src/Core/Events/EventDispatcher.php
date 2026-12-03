<?php

declare(strict_types=1);

namespace ZiraPHP\Core\Events;

use Psr\EventDispatcher\EventDispatcherInterface;
use Psr\EventDispatcher\ListenerProviderInterface;
use Psr\EventDispatcher\StoppableEventInterface;

/** PSR-14 dispatcher: calls listeners in order until propagation stops. */
final class EventDispatcher implements EventDispatcherInterface
{
    public function __construct(private readonly ListenerProviderInterface $provider)
    {
    }

    /**
     * @template T of object
     * @param T $event
     * @return T The same event, after listeners ran.
     */
    public function dispatch(object $event): object
    {
        if ($this->isStopped($event)) {
            return $event;
        }

        /** @var callable $listener PSR-14 providers return callables. */
        foreach ($this->provider->getListenersForEvent($event) as $listener) {
            $listener($event);
            // Listeners mutate the event, so its state is read again after each call.
            if ($this->isStopped($event)) {
                break;
            }
        }

        return $event;
    }

    /** @phpstan-impure Listeners change the answer between calls. */
    private function isStopped(object $event): bool
    {
        return $event instanceof StoppableEventInterface && $event->isPropagationStopped();
    }
}
