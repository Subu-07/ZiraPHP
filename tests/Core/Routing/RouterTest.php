<?php

declare(strict_types=1);

namespace ZiraPHP\Tests\Core\Routing;

use InvalidArgumentException;
use Nyholm\Psr7\ServerRequest;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use ZiraPHP\Core\Routing\Exception\MethodNotAllowedException;
use ZiraPHP\Core\Routing\Exception\RouteNotFoundException;
use ZiraPHP\Core\Routing\RouteMatch;
use ZiraPHP\Core\Routing\Router;
use ZiraPHP\Interfaces\Routing\RouterInterface;

#[CoversClass(Router::class)]
#[CoversClass(RouteMatch::class)]
#[CoversClass(RouteNotFoundException::class)]
#[CoversClass(MethodNotAllowedException::class)]
final class RouterTest extends TestCase
{
    private Router $router;

    protected function setUp(): void
    {
        $this->router = new Router();
    }

    public function testVerbHelpers(): void
    {
        $verbs = [
            'GET' => $this->router->get('/r', 'h'),
            'POST' => $this->router->post('/r', 'h'),
            'PUT' => $this->router->put('/r', 'h'),
            'PATCH' => $this->router->patch('/r', 'h'),
            'DELETE' => $this->router->delete('/r', 'h'),
            'OPTIONS' => $this->router->options('/r', 'h'),
        ];

        foreach ($verbs as $method => $route) {
            self::assertSame([$method], $route->getMethods());
            self::assertSame($route, $this->router->match(new ServerRequest($method, '/r'))->getRoute());
        }
        self::assertSame(array_values($verbs), $this->router->getRoutes());
    }

    public function testAnyAndMap(): void
    {
        $any = $this->router->any('/any', 'h');
        $mapped = $this->router->map(['GET', 'POST'], '/mapped', 'h');

        self::assertSame(['GET', 'HEAD', 'POST', 'PUT', 'PATCH', 'DELETE', 'OPTIONS'], $any->getMethods());
        self::assertSame($mapped, $this->router->match(new ServerRequest('POST', '/mapped/'))->getRoute());
    }

    public function testMatchReturnsDecodedParameters(): void
    {
        $route = $this->router->get('/users/{id:\d+}/{tab}', 'h');

        $match = $this->router->match(new ServerRequest('GET', 'https://example.test/users/42/two%20words?x=1'));

        self::assertSame($route, $match->getRoute());
        self::assertSame(['id' => '42', 'tab' => 'two words'], $match->getParameters());
    }

    public function testHeadFallsBackToGet(): void
    {
        $route = $this->router->get('/', 'h');

        self::assertSame($route, $this->router->match(new ServerRequest('HEAD', '/'))->getRoute());
    }

    public function testFirstMatchingRouteWins(): void
    {
        $static = $this->router->get('/users/me', 'static');
        $this->router->get('/users/{id}', 'dynamic');

        self::assertSame($static, $this->router->match(new ServerRequest('GET', '/users/me'))->getRoute());
    }

    public function testUnknownPathThrowsNotFound(): void
    {
        $this->router->get('/', 'h');

        $this->expectException(RouteNotFoundException::class);
        $this->expectExceptionMessage('No route matches GET /missing.');

        $this->router->match(new ServerRequest('GET', '/missing'));
    }

    public function testWrongMethodListsAllowedMethods(): void
    {
        $this->router->get('/items', 'h');
        $this->router->post('/items', 'h');

        try {
            $this->router->match(new ServerRequest('DELETE', '/items'));
            self::fail('Expected MethodNotAllowedException.');
        } catch (MethodNotAllowedException $exception) {
            self::assertSame(['GET', 'POST', 'HEAD'], $exception->getAllowedMethods());
            self::assertStringContainsString('DELETE is not allowed for /items', $exception->getMessage());
        }
    }

    public function testGroupsNestPrefixesAndMiddleware(): void
    {
        $this->router->group('/api/', function (RouterInterface $router): void {
            $router->get('/', 'index');
            $router->group('v1', function (RouterInterface $router): void {
                $router->get('/users', 'users')->middleware('route');
            }, ['inner']);
        }, ['outer']);
        $outside = $this->router->get('/outside', 'h');

        [$index, $users] = $this->router->getRoutes();
        self::assertSame('/api', $index->getPath());
        self::assertSame(['outer'], $index->getMiddleware());
        self::assertSame('/api/v1/users', $users->getPath());
        self::assertSame(['outer', 'inner', 'route'], $users->getMiddleware());
        self::assertSame('/outside', $outside->getPath());
        self::assertSame([], $outside->getMiddleware());
    }

    public function testGroupStateIsRestoredAfterAnException(): void
    {
        try {
            $this->router->group('/admin', static function (): void {
                throw new RuntimeException('boom');
            }, ['auth']);
        } catch (RuntimeException) {
        }

        $route = $this->router->get('/public', 'h');

        self::assertSame('/public', $route->getPath());
        self::assertSame([], $route->getMiddleware());
    }

    public function testGenerateByName(): void
    {
        $this->router->get('/users/{id}', 'h')->name('users.show');

        self::assertSame('/users/5', $this->router->generate('users.show', ['id' => 5]));
    }

    public function testGenerateUnknownName(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('No route is named "missing".');

        $this->router->generate('missing');
    }
}
