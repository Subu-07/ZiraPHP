# Container

`ZiraPHP\Core\Container\Container` implements PSR-11 plus
`ZiraPHP\Interfaces\Container\ContainerInterface`.

## Registering

```php
$container->set('config.app_name', 'Blog');                      // a value
$container->bind(MailerInterface::class, SmtpMailer::class);      // new instance per get()
$container->singleton(Connection::class, fn ($c) => new Connection(
    $c->get('config.dsn'),
));                                                                // built once
$container->singleton(Cache::class);                              // autowire, shared
```

`bound($id)` tells whether an id was registered; `has($id)` also returns true
for classes that can be autowired.

## Autowiring

Concrete classes never need registering. Constructor parameters are resolved by
type; scalar parameters need a default, a `#[Inject]` attribute, or an explicit
value.

```php
use ZiraPHP\Core\Container\Attribute\Inject;
use ZiraPHP\Core\Container\Attribute\Singleton;

#[Singleton]
final class Clock {}

final class Greeter
{
    public function __construct(
        private Clock $clock,
        #[Inject('config.app_name')] private string $appName,
        private ?LoggerInterface $logger = null, // stays null unless LoggerInterface is registered
    ) {}
}
```

## Building with arguments

```php
$report = $container->make(Report::class, ['year' => 2026]);
```

`make()` always builds a new object, even for singletons. Keys may be parameter
names or class names.

## Calling

```php
$container->call([PostController::class, 'show'], ['id' => '7']);
$container->call('App\Jobs\Cleanup::run');
$container->call(InvokableAction::class);
$container->call(fn (Greeter $g, string $name) => $g->hello($name), ['name' => 'Ada']);
```

Values are passed the way PHP passes them to internal callers, so a numeric
string route parameter fills an `int $id` parameter.

## Errors

- `NotFoundException` (PSR `NotFoundExceptionInterface`): unknown id or class.
- `ContainerException` (PSR `ContainerExceptionInterface`): abstract classes,
  unresolvable parameters (the message names the parameter and its owner),
  circular dependencies (the message shows the chain), non-callables.
