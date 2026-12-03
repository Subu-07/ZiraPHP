<?php

declare(strict_types=1);

namespace ZiraPHP\Interfaces;

use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;
use ZiraPHP\Interfaces\Container\ContainerInterface;
use ZiraPHP\Interfaces\Container\ServiceProviderInterface;
use ZiraPHP\Interfaces\Routing\RouterInterface;

/**
 * The application: owns the container and router, and turns a server
 * request into a response through the global middleware pipeline.
 */
interface ApplicationInterface extends RequestHandlerInterface
{
    public function getContainer(): ContainerInterface;

    public function getRouter(): RouterInterface;

    /** Absolute path inside the application's base directory. */
    public function basePath(string $path = ''): string;

    /**
     * Register a service provider. Providers registered after boot() are booted at once.
     *
     * @param ServiceProviderInterface|class-string<ServiceProviderInterface> $provider
     */
    public function register(ServiceProviderInterface|string $provider): void;

    /**
     * Add global middleware, run for every request in the order added.
     *
     * @param MiddlewareInterface|string $middleware An instance, or a container id resolved on first use.
     */
    public function pipe(MiddlewareInterface|string $middleware): void;

    /** Boot registered providers. Safe to call more than once. */
    public function boot(): void;

    /** Handle a request (from PHP globals when null) and send the response. */
    public function run(?ServerRequestInterface $request = null): void;
}
