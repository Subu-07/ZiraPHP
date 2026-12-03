<?php

declare(strict_types=1);

namespace ZiraPHP\Core\Http;

use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;

/**
 * One position in a running pipeline. Immutable, so calling $next twice
 * from a middleware runs the rest of the pipeline twice, as PSR-15 expects.
 *
 * @internal
 */
final class PipelineStep implements RequestHandlerInterface
{
    /** @param list<MiddlewareInterface> $middleware */
    public function __construct(
        private readonly array $middleware,
        private readonly RequestHandlerInterface $fallback,
        private readonly int $index = 0,
    ) {
    }

    public function handle(ServerRequestInterface $request): ResponseInterface
    {
        $current = $this->middleware[$this->index] ?? null;
        if ($current === null) {
            return $this->fallback->handle($request);
        }

        return $current->process($request, new self($this->middleware, $this->fallback, $this->index + 1));
    }
}
