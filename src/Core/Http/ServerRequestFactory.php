<?php

declare(strict_types=1);

namespace ZiraPHP\Core\Http;

use Nyholm\Psr7\Factory\Psr17Factory;
use Nyholm\Psr7Server\ServerRequestCreator;
use Psr\Http\Message\ServerRequestInterface;

/** Builds the PSR-7 server request from PHP's superglobals. */
final class ServerRequestFactory
{
    private readonly ServerRequestCreator $creator;

    public function __construct(?Psr17Factory $factory = null)
    {
        $factory ??= new Psr17Factory();
        $this->creator = new ServerRequestCreator($factory, $factory, $factory, $factory);
    }

    public function fromGlobals(): ServerRequestInterface
    {
        return $this->creator->fromGlobals();
    }
}
