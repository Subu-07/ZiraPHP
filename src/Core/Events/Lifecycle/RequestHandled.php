<?php

declare(strict_types=1);

namespace ZiraPHP\Core\Events\Lifecycle;

use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

/** Dispatched after a request produced a response, before it is sent. */
final class RequestHandled
{
    public function __construct(
        public readonly ServerRequestInterface $request,
        public readonly ResponseInterface $response,
    ) {
    }
}
