<?php

declare(strict_types=1);

namespace ZiraPHP\Tests\Core\Http;

use Nyholm\Psr7\Response;
use Nyholm\Psr7\ServerRequest;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;
use stdClass;
use UnexpectedValueException;
use ZiraPHP\Core\Container\Container;
use ZiraPHP\Core\Http\LazyMiddleware;
use ZiraPHP\Core\Http\MiddlewarePipeline;
use ZiraPHP\Core\Http\MiddlewareResolver;
use ZiraPHP\Core\Http\PipelineStep;
use ZiraPHP\Tests\Fixtures\HeaderMiddleware;

#[CoversClass(MiddlewarePipeline::class)]
#[CoversClass(PipelineStep::class)]
#[CoversClass(LazyMiddleware::class)]
#[CoversClass(MiddlewareResolver::class)]
final class MiddlewarePipelineTest extends TestCase
{
    public function testFallbackRunsWithNoMiddleware(): void
    {
        $response = (new MiddlewarePipeline($this->traceHandler()))->handle(new ServerRequest('GET', '/'));

        self::assertSame('', (string) $response->getBody());
    }

    public function testMiddlewareRunsInOrderAroundTheFallback(): void
    {
        $pipeline = new MiddlewarePipeline($this->traceHandler(), [new HeaderMiddleware('outer')]);
        $pipeline->pipe(new HeaderMiddleware('inner'));

        $response = $pipeline->handle(new ServerRequest('GET', '/'));

        self::assertSame('outer,inner', (string) $response->getBody());
        self::assertSame(['inner', 'outer'], $response->getHeader('X-Trace'));
    }

    public function testMiddlewareCanShortCircuit(): void
    {
        $stop = new class () implements MiddlewareInterface {
            public function process(
                ServerRequestInterface $request,
                RequestHandlerInterface $handler,
            ): ResponseInterface {
                return new Response(401, [], 'stopped');
            }
        };

        $pipeline = new MiddlewarePipeline($this->traceHandler(), [$stop, new HeaderMiddleware('never')]);
        $response = $pipeline->handle(new ServerRequest('GET', '/'));

        self::assertSame(401, $response->getStatusCode());
        self::assertSame('stopped', (string) $response->getBody());
    }

    public function testPipelineIsReusable(): void
    {
        $pipeline = new MiddlewarePipeline($this->traceHandler(), [new HeaderMiddleware('a')]);

        self::assertSame('a', (string) $pipeline->handle(new ServerRequest('GET', '/'))->getBody());
        self::assertSame('a', (string) $pipeline->handle(new ServerRequest('GET', '/'))->getBody());
    }

    public function testResolverWrapsIdsLazily(): void
    {
        $container = new Container();
        $container->set('mw.lazy', new HeaderMiddleware('lazy'));
        $direct = new HeaderMiddleware('direct');

        $resolved = (new MiddlewareResolver($container))->resolveAll([$direct, 'mw.lazy']);

        self::assertSame($direct, $resolved[0]);
        self::assertInstanceOf(LazyMiddleware::class, $resolved[1]);
        $response = (new MiddlewarePipeline($this->traceHandler(), $resolved))->handle(new ServerRequest('GET', '/'));
        self::assertSame('direct,lazy', (string) $response->getBody());
    }

    public function testLazyMiddlewareRejectsOtherServices(): void
    {
        $container = new Container();
        $container->set('mw.bad', new stdClass());

        $this->expectException(UnexpectedValueException::class);
        $this->expectExceptionMessage('Middleware "mw.bad" must implement');

        (new LazyMiddleware($container, 'mw.bad'))->process(new ServerRequest('GET', '/'), $this->traceHandler());
    }

    /** Responds with the request's "trace" attribute joined by commas. */
    private function traceHandler(): RequestHandlerInterface
    {
        return new class () implements RequestHandlerInterface {
            public function handle(ServerRequestInterface $request): ResponseInterface
            {
                $trace = $request->getAttribute('trace', []);

                return new Response(200, [], implode(',', array_filter(is_array($trace) ? $trace : [], 'is_string')));
            }
        };
    }
}
