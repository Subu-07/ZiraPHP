<?php

declare(strict_types=1);

namespace ZiraPHP\Core\Http;

use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;

/**
 * PSR-15 handler that runs middleware in the order added, then the
 * fallback handler. Any middleware may return early.
 */
final class MiddlewarePipeline implements RequestHandlerInterface
{
    /** @var list<MiddlewareInterface> */
    private array $middleware = [];

    /** @param iterable<MiddlewareInterface> $middleware */
    public function __construct(private readonly RequestHandlerInterface $fallback, iterable $middleware = [])
    {
        foreach ($middleware as $item) {
            $this->pipe($item);
        }
    }

    public function pipe(MiddlewareInterface $middleware): void
    {
        $this->middleware[] = $middleware;
    }

    public function handle(ServerRequestInterface $request): ResponseInterface
    {
        return (new PipelineStep($this->middleware, $this->fallback))->handle($request);
    }
}
