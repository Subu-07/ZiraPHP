<?php

declare(strict_types=1);

namespace ZiraPHP\Tests\Core;

use InvalidArgumentException;
use LogicException;
use Nyholm\Psr7\Response;
use Nyholm\Psr7\ServerRequest;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Psr\EventDispatcher\EventDispatcherInterface;
use Psr\Http\Message\ResponseFactoryInterface;
use Psr\Http\Message\ServerRequestInterface;
use RuntimeException;
use stdClass;
use UnexpectedValueException;
use ZiraPHP\Core\Application;
use ZiraPHP\Core\Container\Container;
use ZiraPHP\Core\Events\Lifecycle\ApplicationBooted;
use ZiraPHP\Core\Events\Lifecycle\RequestHandled;
use ZiraPHP\Core\Http\Exception\HttpException;
use ZiraPHP\Core\Routing\RouteDispatcher;
use ZiraPHP\Core\Routing\RouteHandler;
use ZiraPHP\Interfaces\ApplicationInterface;
use ZiraPHP\Interfaces\Events\ListenerRegistryInterface;
use ZiraPHP\Interfaces\Routing\RouteMatchInterface;
use ZiraPHP\Tests\Fixtures\FriendlyGreeter;
use ZiraPHP\Tests\Fixtures\GreeterInterface;
use ZiraPHP\Tests\Fixtures\HeaderMiddleware;
use ZiraPHP\Tests\Fixtures\HelloHandler;
use ZiraPHP\Tests\Fixtures\RecordingProvider;
use ZiraPHP\Tests\Fixtures\UserController;

#[CoversClass(Application::class)]
#[CoversClass(RouteDispatcher::class)]
#[CoversClass(RouteHandler::class)]
#[CoversClass(HttpException::class)]
#[CoversClass(ApplicationBooted::class)]
#[CoversClass(RequestHandled::class)]
final class ApplicationTest extends TestCase
{
    private Application $app;

    protected function setUp(): void
    {
        $this->app = new Application(__DIR__ . '/');
    }

    public function testBasePath(): void
    {
        self::assertSame(__DIR__, $this->app->basePath());
        self::assertSame(__DIR__ . DIRECTORY_SEPARATOR . 'config/app.php', $this->app->basePath('/config/app.php'));
        self::assertFalse($this->app->isDebug());
    }

    public function testRegistersItselfAndDefaults(): void
    {
        $container = $this->app->getContainer();

        self::assertSame($this->app, $container->get(ApplicationInterface::class));
        self::assertSame($this->app->getRouter(), $this->app->getRouter());
        self::assertInstanceOf(ResponseFactoryInterface::class, $container->get(ResponseFactoryInterface::class));
    }

    public function testDefaultsDoNotReplaceExistingBindings(): void
    {
        $container = new Container();
        $factory = new \Nyholm\Psr7\Factory\Psr17Factory();
        $container->set(ResponseFactoryInterface::class, $factory);

        $app = new Application(__DIR__, $container);

        self::assertSame($container, $app->getContainer());
        self::assertSame($factory, $container->get(ResponseFactoryInterface::class));
    }

    public function testMisconfiguredServiceIsReported(): void
    {
        $container = new Container();
        $container->set(\ZiraPHP\Interfaces\Routing\RouterInterface::class, new stdClass());
        $app = new Application(__DIR__, $container);

        $this->expectException(LogicException::class);
        $this->expectExceptionMessage('must be an instance of it; got stdClass');

        $app->getRouter();
    }

    public function testClosureRouteReturningString(): void
    {
        $this->app->getRouter()->get('/', static fn (): string => '<h1>Home</h1>');

        $response = $this->app->handle(new ServerRequest('GET', '/'));

        self::assertSame(200, $response->getStatusCode());
        self::assertSame('<h1>Home</h1>', (string) $response->getBody());
        self::assertSame('text/html; charset=utf-8', $response->getHeaderLine('Content-Type'));
    }

    public function testRouteParametersAndRequestAreInjected(): void
    {
        $this->app->getRouter()->get(
            '/hello/{name}',
            static fn (string $name, ServerRequestInterface $request): array => [
                'name' => $name,
                'attribute' => $request->getAttribute('name'),
                'matched' => $request->getAttribute(RouteMatchInterface::class) instanceof RouteMatchInterface,
            ],
        );

        $response = $this->app->handle(new ServerRequest('GET', '/hello/Ada'));

        self::assertSame('{"name":"Ada","attribute":"Ada","matched":true}', (string) $response->getBody());
    }

    public function testControllerArrayHandlerWithProviderBinding(): void
    {
        $this->app->register(new RecordingProvider());
        $this->app->getRouter()->get('/users/{id:\d+}', [UserController::class, 'show']);

        $response = $this->app->handle(new ServerRequest('GET', '/users/3'));

        self::assertSame('{"id":3,"greeting":"Hello, user!","path":"/users/3"}', (string) $response->getBody());
    }

    public function testRequestHandlerClassAndInstanceHandlers(): void
    {
        $this->app->getRouter()->get('/a/{name}', HelloHandler::class);
        $this->app->getRouter()->get('/b', new HelloHandler());

        self::assertSame('hello Zed', (string) $this->app->handle(new ServerRequest('GET', '/a/Zed'))->getBody());
        self::assertSame('hello world', (string) $this->app->handle(new ServerRequest('GET', '/b'))->getBody());
    }

    public function testGlobalThenGroupThenRouteMiddleware(): void
    {
        $this->app->getContainer()->set('mw.global', new HeaderMiddleware('global'));
        $this->app->pipe('mw.global');
        $router = $this->app->getRouter();
        $router->group('/admin', static function ($router): void {
            $trace = static fn (ServerRequestInterface $request): array => (array) $request->getAttribute('trace');
            $router->get('/', $trace)->middleware(new HeaderMiddleware('route'));
        }, [new HeaderMiddleware('group')]);

        $response = $this->app->handle(new ServerRequest('GET', '/admin'));

        self::assertSame('["global","group","route"]', (string) $response->getBody());
        self::assertSame(['route', 'group', 'global'], $response->getHeader('X-Trace'));
    }

    public function testNotFoundAndMethodNotAllowed(): void
    {
        $this->app->getRouter()->post('/items', static fn (): null => null);

        $notFound = $this->app->handle(new ServerRequest('GET', '/missing'));
        self::assertSame(404, $notFound->getStatusCode());
        self::assertSame('Not Found', (string) $notFound->getBody());

        $notAllowed = $this->app->handle(new ServerRequest('GET', '/items'));
        self::assertSame(405, $notAllowed->getStatusCode());
        self::assertSame('POST', $notAllowed->getHeaderLine('Allow'));

        self::assertSame(204, $this->app->handle(new ServerRequest('POST', '/items'))->getStatusCode());
    }

    public function testHandlersCanThrowHttpExceptions(): void
    {
        $this->app->getRouter()->get('/teapot', static function (): never {
            throw new HttpException(418, '', ['X-Reason' => 'short']);
        });

        $response = $this->app->handle(new ServerRequest('GET', '/teapot'));

        self::assertSame(418, $response->getStatusCode());
        self::assertSame('Error', (string) $response->getBody());
        self::assertSame('short', $response->getHeaderLine('X-Reason'));
    }

    public function testUnexpectedErrorsAreHiddenOutsideDebug(): void
    {
        $this->app->getRouter()->get('/boom', static function (): never {
            throw new RuntimeException('secret detail');
        });

        $response = $this->app->handle(new ServerRequest('GET', '/boom'));

        self::assertSame(500, $response->getStatusCode());
        self::assertSame('Internal Server Error', (string) $response->getBody());
    }

    public function testDebugModeShowsErrorDetails(): void
    {
        $app = new Application(__DIR__, null, true);
        $app->getRouter()->get('/boom', static function (): never {
            throw new RuntimeException('secret detail');
        });

        $body = (string) $app->handle(new ServerRequest('GET', '/boom'))->getBody();

        self::assertTrue($app->isDebug());
        self::assertStringStartsWith('RuntimeException: secret detail', $body);
    }

    public function testInvalidHandlersBecomeServerErrors(): void
    {
        $app = new Application(__DIR__, null, true);
        $app->getRouter()->get('/int', 42);
        $app->getRouter()->get('/object', static fn (): stdClass => new stdClass());

        self::assertStringContainsString(
            UnexpectedValueException::class . ': Route "/int" has a handler of type int',
            (string) $app->handle(new ServerRequest('GET', '/int'))->getBody(),
        );
        self::assertStringContainsString(
            'returned stdClass',
            (string) $app->handle(new ServerRequest('GET', '/object'))->getBody(),
        );
    }

    public function testRouteHandlerRequiresAMatch(): void
    {
        $handler = $this->app->getContainer()->get(RouteHandler::class);
        self::assertInstanceOf(RouteHandler::class, $handler);

        $this->expectException(LogicException::class);

        $handler->handle(new ServerRequest('GET', '/'));
    }

    public function testProvidersRegisterThenBootOnce(): void
    {
        $provider = new RecordingProvider();
        $this->app->register($provider);
        self::assertSame(['register'], $provider->calls);
        self::assertInstanceOf(FriendlyGreeter::class, $this->app->getContainer()->get(GreeterInterface::class));

        $this->app->boot();
        $this->app->boot();
        self::assertSame(['register', 'boot'], $provider->calls);

        $response = $this->app->handle(new ServerRequest('GET', '/provided'));
        self::assertSame('from provider', (string) $response->getBody());
    }

    public function testProviderRegisteredAfterBootIsBootedImmediately(): void
    {
        $this->app->boot();
        $this->app->register(RecordingProvider::class);

        self::assertSame(200, $this->app->handle(new ServerRequest('GET', '/provided'))->getStatusCode());
    }

    public function testRegisterRejectsNonProviders(): void
    {
        $this->expectException(InvalidArgumentException::class);

        /** @phpstan-ignore argument.type (deliberately not a provider) */
        $this->app->register(stdClass::class);
    }

    public function testLifecycleEventsAreDispatched(): void
    {
        $seen = [];
        $listeners = $this->app->getContainer()->get(ListenerRegistryInterface::class);
        self::assertInstanceOf(ListenerRegistryInterface::class, $listeners);
        $listeners->listen(ApplicationBooted::class, function (ApplicationBooted $event) use (&$seen): void {
            $seen[] = $event->application === $this->app ? 'booted' : 'wrong app';
        });
        $listeners->listen(RequestHandled::class, function (RequestHandled $event) use (&$seen): void {
            $seen[] = $event->request->getMethod() . ' ' . $event->response->getStatusCode();
        });

        $this->app->handle(new ServerRequest('GET', '/nothing'));
        $this->app->handle(new ServerRequest('POST', '/nothing'));

        self::assertSame(['booted', 'GET 404', 'POST 404'], $seen);
        self::assertSame(
            $this->app->getContainer()->get(EventDispatcherInterface::class),
            $this->app->getContainer()->get(EventDispatcherInterface::class),
        );
    }

    public function testRunEmitsTheResponse(): void
    {
        $this->app->getRouter()->get('/', static fn (): Response => new Response(200, [], 'emitted'));
        $this->expectOutputString('emitted');

        $this->app->run(new ServerRequest('GET', '/'));
        $this->app->run(new ServerRequest('HEAD', '/'));
    }
}
