<?php

declare(strict_types=1);

namespace ZiraPHP\Core\Routing;

use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\RequestHandlerInterface;
use ZiraPHP\Core\Http\Exception\HttpException;
use ZiraPHP\Core\Http\MiddlewarePipeline;
use ZiraPHP\Core\Http\MiddlewareResolver;
use ZiraPHP\Core\Http\Responder;
use ZiraPHP\Interfaces\Container\ContainerInterface;
use ZiraPHP\Interfaces\Routing\Exception\MethodNotAllowedExceptionInterface;
use ZiraPHP\Interfaces\Routing\Exception\RouteNotFoundExceptionInterface;
use ZiraPHP\Interfaces\Routing\RouteMatchInterface;
use ZiraPHP\Interfaces\Routing\RouterInterface;

/**
 * Matches the request, stores the match and path parameters as request
 * attributes, then runs the route's middleware and handler.
 *
 * Unmatched requests raise HttpException 404, or 405 with an Allow header.
 */
final class RouteDispatcher implements RequestHandlerInterface
{
    public function __construct(
        private readonly RouterInterface $router,
        private readonly ContainerInterface $container,
        private readonly Responder $responder,
    ) {
    }

    public function handle(ServerRequestInterface $request): ResponseInterface
    {
        try {
            $match = $this->router->match($request);
        } catch (RouteNotFoundExceptionInterface $exception) {
            throw HttpException::notFound($exception);
        } catch (MethodNotAllowedExceptionInterface $exception) {
            throw HttpException::methodNotAllowed($exception->getAllowedMethods(), $exception);
        }

        $request = $request->withAttribute(RouteMatchInterface::class, $match);
        foreach ($match->getParameters() as $name => $value) {
            $request = $request->withAttribute($name, $value);
        }

        $middleware = (new MiddlewareResolver($this->container))->resolveAll($match->getRoute()->getMiddleware());

        return (new MiddlewarePipeline(new RouteHandler($this->container, $this->responder), $middleware))
            ->handle($request);
    }
}
