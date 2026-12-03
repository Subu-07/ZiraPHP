<?php

declare(strict_types=1);

namespace ZiraPHP\Core\Routing;

use LogicException;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\RequestHandlerInterface;
use UnexpectedValueException;
use ZiraPHP\Core\Http\Responder;
use ZiraPHP\Interfaces\Container\ContainerInterface;
use ZiraPHP\Interfaces\Routing\RouteMatchInterface;

/**
 * Runs the matched route's handler.
 *
 * A handler is a PSR-15 RequestHandlerInterface (instance or class name) or
 * anything ContainerInterface::call() accepts. Callables receive path
 * parameters by name and the request by type; their return value goes
 * through Responder::fromValue().
 */
final class RouteHandler implements RequestHandlerInterface
{
    public function __construct(
        private readonly ContainerInterface $container,
        private readonly Responder $responder,
    ) {
    }

    public function handle(ServerRequestInterface $request): ResponseInterface
    {
        $match = $request->getAttribute(RouteMatchInterface::class);
        if (!$match instanceof RouteMatchInterface) {
            throw new LogicException('RouteHandler needs a matched route; run it through RouteDispatcher.');
        }

        $handler = $match->getRoute()->getHandler();
        if (is_string($handler) && is_a($handler, RequestHandlerInterface::class, true)) {
            $handler = $this->container->get($handler);
        }
        if ($handler instanceof RequestHandlerInterface) {
            return $handler->handle($request);
        }
        if (!is_callable($handler) && !is_array($handler) && !is_string($handler)) {
            throw new UnexpectedValueException(sprintf(
                'Route "%s" has a handler of type %s, which cannot be called.',
                $match->getRoute()->getPath(),
                get_debug_type($handler),
            ));
        }

        $result = $this->container->call(
            $handler,
            [...$match->getParameters(), ServerRequestInterface::class => $request],
        );

        return $this->responder->fromValue($result);
    }
}
