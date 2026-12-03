# Events

ZiraPHP uses PSR-14. Any object is an event.

```php
use Psr\EventDispatcher\EventDispatcherInterface;
use ZiraPHP\Interfaces\Events\ListenerRegistryInterface;

final class UserRegistered
{
    public function __construct(public readonly int $userId) {}
}

$listeners = $app->getContainer()->get(ListenerRegistryInterface::class);
$listeners->listen(UserRegistered::class, fn (UserRegistered $e) => $mailer->welcome($e->userId));
$listeners->listen(UserRegistered::class, fn (UserRegistered $e) => $audit->log($e), priority: 10);

$events = $app->getContainer()->get(EventDispatcherInterface::class);
$events->dispatch(new UserRegistered(42));
```

- Higher priority runs first; equal priorities run in registration order.
- Listening to a parent class or an interface catches every event that
  extends or implements it.
- Extend `ZiraPHP\Core\Events\StoppableEvent` and call `stopPropagation()` to
  stop later listeners.

## Lifecycle events

| Event | When |
| --- | --- |
| `ZiraPHP\Core\Events\Lifecycle\ApplicationBooted` | Once, after providers boot |
| `ZiraPHP\Core\Events\Lifecycle\RequestHandled` | After each request has a response, before sending |
