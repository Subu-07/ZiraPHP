<?php

declare(strict_types=1);

namespace ZiraPHP\Tests\Fixtures;

use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;

/** Appends its label to the X-Trace request attribute and response header. */
final class HeaderMiddleware implements MiddlewareInterface
{
    public function __construct(private readonly string $label = 'header')
    {
    }

    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        $trace = $request->getAttribute('trace', []);
        $trace = is_array($trace) ? $trace : [];
        $response = $handler->handle($request->withAttribute('trace', [...$trace, $this->label]));

        return $response->withAddedHeader('X-Trace', $this->label);
    }
}
