<?php

declare(strict_types=1);

namespace ZiraPHP\Tests\Core\Events;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use stdClass;
use ZiraPHP\Core\Events\EventDispatcher;
use ZiraPHP\Core\Events\ListenerProvider;
use ZiraPHP\Core\Events\StoppableEvent;
use ZiraPHP\Tests\Fixtures\Auditable;
use ZiraPHP\Tests\Fixtures\UserRegistered;

#[CoversClass(EventDispatcher::class)]
#[CoversClass(ListenerProvider::class)]
#[CoversClass(StoppableEvent::class)]
final class EventDispatcherTest extends TestCase
{
    private ListenerProvider $listeners;

    private EventDispatcher $dispatcher;

    protected function setUp(): void
    {
        $this->listeners = new ListenerProvider();
        $this->dispatcher = new EventDispatcher($this->listeners);
    }

    public function testReturnsTheSameEventWithNoListeners(): void
    {
        $event = new stdClass();

        self::assertSame($event, $this->dispatcher->dispatch($event));
    }

    public function testHigherPriorityRunsFirstThenRegistrationOrder(): void
    {
        $this->listeners->listen(UserRegistered::class, $this->logger('low'), -5);
        $this->listeners->listen(UserRegistered::class, $this->logger('first'));
        $this->listeners->listen(UserRegistered::class, $this->logger('high'), 10);
        $this->listeners->listen(UserRegistered::class, $this->logger('second'));

        $event = $this->dispatcher->dispatch(new UserRegistered());

        self::assertSame(['high', 'first', 'second', 'low'], $event->log);
    }

    public function testListenersForParentClassesAndInterfacesReceiveTheEvent(): void
    {
        $this->listeners->listen(Auditable::class, $this->logger('interface'));
        $this->listeners->listen(StoppableEvent::class, $this->logger('parent'), 1);
        $this->listeners->listen(UserRegistered::class, $this->logger('class'));
        $this->listeners->listen(stdClass::class, $this->logger('unrelated'));

        $event = $this->dispatcher->dispatch(new UserRegistered());

        self::assertSame(['parent', 'interface', 'class'], $event->log);
    }

    public function testStoppingPropagationSkipsLaterListeners(): void
    {
        $this->listeners->listen(UserRegistered::class, function (UserRegistered $event): void {
            $event->log[] = 'stopper';
            $event->stopPropagation();
        });
        $this->listeners->listen(UserRegistered::class, $this->logger('skipped'));

        $event = $this->dispatcher->dispatch(new UserRegistered());

        self::assertSame(['stopper'], $event->log);
        self::assertTrue($event->isPropagationStopped());
    }

    public function testAlreadyStoppedEventReachesNoListener(): void
    {
        $this->listeners->listen(UserRegistered::class, $this->logger('skipped'));
        $event = new UserRegistered();
        $event->stopPropagation();

        self::assertSame([], $this->dispatcher->dispatch($event)->log);
    }

    public function testNonStoppableEventsReachEveryListener(): void
    {
        $calls = 0;
        $this->listeners->listen(stdClass::class, function () use (&$calls): void {
            $calls++;
        });
        $this->listeners->listen(stdClass::class, function () use (&$calls): void {
            $calls++;
        });

        $this->dispatcher->dispatch(new stdClass());

        self::assertSame(2, $calls);
    }

    /** @return \Closure(UserRegistered): void */
    private function logger(string $label): \Closure
    {
        return static function (UserRegistered $event) use ($label): void {
            $event->log[] = $label;
        };
    }
}
