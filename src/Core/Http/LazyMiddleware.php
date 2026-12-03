<?php

declare(strict_types=1);

namespace ZiraPHP\Core\Http;

use Psr\Container\ContainerInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;
use UnexpectedValueException;

/** Resolves middleware from the container only when a request reaches it. */
final class LazyMiddleware implements MiddlewareInterface
{
    public function __construct(
        private readonly ContainerInterface $container,
        private readonly string $id,
    ) {
    }

    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        $middleware = $this->container->get($this->id);
        if (!$middleware instanceof MiddlewareInterface) {
            throw new UnexpectedValueException(sprintf(
                'Middleware "%s" must implement %s; the container returned %s.',
                $this->id,
                MiddlewareInterface::class,
                get_debug_type($middleware),
            ));
        }

        return $middleware->process($request, $handler);
    }
}
