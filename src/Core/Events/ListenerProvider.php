<?php

declare(strict_types=1);

namespace ZiraPHP\Core\Events;

use Psr\EventDispatcher\ListenerProviderInterface;
use ReflectionClass;
use ZiraPHP\Interfaces\Events\ListenerRegistryInterface;

/**
 * Listeners keyed by event class or interface. An event reaches listeners
 * of its own class, its parent classes and its interfaces.
 */
final class ListenerProvider implements ListenerProviderInterface, ListenerRegistryInterface
{
    /** @var array<string, list<array{priority: int, order: int, listener: callable}>> */
    private array $listeners = [];

    private int $order = 0;

    public function listen(string $eventType, callable $listener, int $priority = 0): void
    {
        $this->listeners[$eventType][] = [
            'priority' => $priority,
            'order' => $this->order++,
            'listener' => $listener,
        ];
    }

    /** @return list<callable> */
    public function getListenersForEvent(object $event): iterable
    {
        $matched = [];
        foreach ($this->typesOf($event) as $type) {
            foreach ($this->listeners[$type] ?? [] as $entry) {
                $matched[] = $entry;
            }
        }

        usort(
            $matched,
            static fn (array $a, array $b): int => [$b['priority'], $a['order']] <=> [$a['priority'], $b['order']],
        );

        return array_map(static fn (array $entry): callable => $entry['listener'], $matched);
    }

    /** @return list<string> */
    private function typesOf(object $event): array
    {
        $types = [];
        for ($class = new ReflectionClass($event); $class !== false; $class = $class->getParentClass()) {
            $types[] = $class->getName();
        }

        return [...$types, ...(new ReflectionClass($event))->getInterfaceNames()];
    }
}
