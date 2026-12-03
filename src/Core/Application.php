<?php

declare(strict_types=1);

namespace ZiraPHP\Core;

use InvalidArgumentException;
use LogicException;
use Nyholm\Psr7\Factory\Psr17Factory;
use Psr\EventDispatcher\EventDispatcherInterface;
use Psr\EventDispatcher\ListenerProviderInterface;
use Psr\Http\Message\RequestFactoryInterface;
use Psr\Http\Message\ResponseFactoryInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestFactoryInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Message\StreamFactoryInterface;
use Psr\Http\Message\UploadedFileFactoryInterface;
use Psr\Http\Message\UriFactoryInterface;
use Psr\Http\Server\MiddlewareInterface;
use Throwable;
use ZiraPHP\Core\Container\Container;
use ZiraPHP\Core\Events\EventDispatcher;
use ZiraPHP\Core\Events\Lifecycle\ApplicationBooted;
use ZiraPHP\Core\Events\Lifecycle\RequestHandled;
use ZiraPHP\Core\Events\ListenerProvider;
use ZiraPHP\Core\Http\Exception\HttpException;
use ZiraPHP\Core\Http\MiddlewarePipeline;
use ZiraPHP\Core\Http\MiddlewareResolver;
use ZiraPHP\Core\Http\Responder;
use ZiraPHP\Core\Http\ResponseEmitter;
use ZiraPHP\Core\Http\ServerRequestFactory;
use ZiraPHP\Core\Routing\RouteDispatcher;
use ZiraPHP\Core\Routing\Router;
use ZiraPHP\Interfaces\ApplicationInterface;
use ZiraPHP\Interfaces\Container\ContainerInterface;
use ZiraPHP\Interfaces\Container\ServiceProviderInterface;
use ZiraPHP\Interfaces\Events\ListenerRegistryInterface;
use ZiraPHP\Interfaces\Routing\RouterInterface;

/**
 * Minimal application bootstrap.
 *
 * Registers default services (PSR-17 factories, router, event dispatcher,
 * responder) unless the given container already has them, so any default
 * can be replaced by binding it before constructing the application.
 */
final class Application implements ApplicationInterface
{
    private readonly string $basePath;

    private readonly ContainerInterface $container;

    private bool $booted = false;

    /** @var list<ServiceProviderInterface> */
    private array $providers = [];

    /** @var list<MiddlewareInterface|string> */
    private array $middleware = [];

    public function __construct(
        string $basePath,
        ?ContainerInterface $container = null,
        private readonly bool $debug = false,
    ) {
        $this->basePath = rtrim($basePath, '/\\');
        $this->container = $container ?? new Container();
        $this->registerDefaults();
    }

    public function getContainer(): ContainerInterface
    {
        return $this->container;
    }

    public function getRouter(): RouterInterface
    {
        return $this->service(RouterInterface::class);
    }

    public function basePath(string $path = ''): string
    {
        $path = ltrim($path, '/\\');

        return $path === '' ? $this->basePath : $this->basePath . DIRECTORY_SEPARATOR . $path;
    }

    public function isDebug(): bool
    {
        return $this->debug;
    }

    public function register(ServiceProviderInterface|string $provider): void
    {
        if (is_string($provider)) {
            $resolved = $this->container->get($provider);
            if (!$resolved instanceof ServiceProviderInterface) {
                throw new InvalidArgumentException(sprintf(
                    '"%s" is not a %s.',
                    $provider,
                    ServiceProviderInterface::class,
                ));
            }
            $provider = $resolved;
        }

        $provider->register($this->container);
        $this->providers[] = $provider;

        if ($this->booted) {
            $provider->boot($this);
        }
    }

    public function pipe(MiddlewareInterface|string $middleware): void
    {
        $this->middleware[] = $middleware;
    }

    public function boot(): void
    {
        if ($this->booted) {
            return;
        }
        $this->booted = true;

        foreach ($this->providers as $provider) {
            $provider->boot($this);
        }

        $this->service(EventDispatcherInterface::class)->dispatch(new ApplicationBooted($this));
    }

    /**
     * Run the request through global middleware and the router.
     *
     * HttpException becomes a response with its status. Any other exception
     * becomes a 500; its details are shown only in debug mode.
     */
    public function handle(ServerRequestInterface $request): ResponseInterface
    {
        $this->boot();

        $responder = $this->service(Responder::class);
        $pipeline = new MiddlewarePipeline(
            new RouteDispatcher($this->getRouter(), $this->container, $responder),
            (new MiddlewareResolver($this->container))->resolveAll($this->middleware),
        );

        try {
            $response = $pipeline->handle($request);
        } catch (HttpException $exception) {
            $response = $responder->text(
                $exception->getMessage() !== '' ? $exception->getMessage() : 'Error',
                $exception->getStatusCode(),
                $exception->getHeaders(),
            );
        } catch (Throwable $exception) {
            $response = $responder->text($this->describe($exception), 500);
        }

        $this->service(EventDispatcherInterface::class)->dispatch(new RequestHandled($request, $response));

        return $response;
    }

    public function run(?ServerRequestInterface $request = null): void
    {
        $request ??= $this->service(ServerRequestFactory::class)->fromGlobals();
        $response = $this->handle($request);

        $this->service(ResponseEmitter::class)->emit($response, strtoupper($request->getMethod()) === 'HEAD');
    }

    private function registerDefaults(): void
    {
        $this->container->set(ApplicationInterface::class, $this);
        $this->container->set(self::class, $this);

        $this->registerDefault(Psr17Factory::class);
        foreach (
            [
                RequestFactoryInterface::class,
                ResponseFactoryInterface::class,
                ServerRequestFactoryInterface::class,
                StreamFactoryInterface::class,
                UploadedFileFactoryInterface::class,
                UriFactoryInterface::class,
            ] as $factory
        ) {
            $this->registerDefault($factory, Psr17Factory::class);
        }

        $this->registerDefault(RouterInterface::class, Router::class);
        $this->registerDefault(ListenerProvider::class);
        $this->registerDefault(ListenerProviderInterface::class, ListenerProvider::class);
        $this->registerDefault(ListenerRegistryInterface::class, ListenerProvider::class);
        $this->registerDefault(EventDispatcherInterface::class, EventDispatcher::class);
        $this->registerDefault(Responder::class);
        $this->registerDefault(ServerRequestFactory::class);
        $this->registerDefault(ResponseEmitter::class);
    }

    private function registerDefault(string $id, ?string $concrete = null): void
    {
        if (!$this->container->bound($id)) {
            $this->container->singleton($id, $concrete);
        }
    }

    /**
     * @template T of object
     * @param class-string<T> $id
     * @return T
     */
    private function service(string $id): object
    {
        $service = $this->container->get($id);
        if (!$service instanceof $id) {
            throw new LogicException(sprintf(
                'Container entry "%s" must be an instance of it; got %s.',
                $id,
                get_debug_type($service),
            ));
        }

        return $service;
    }

    private function describe(Throwable $exception): string
    {
        if (!$this->debug) {
            return 'Internal Server Error';
        }

        return sprintf(
            "%s: %s\n\n%s",
            $exception::class,
            $exception->getMessage(),
            $exception->getTraceAsString(),
        );
    }
}
