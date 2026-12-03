<?php

declare(strict_types=1);

namespace ZiraPHP\Tests\Core\Routing;

use InvalidArgumentException;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use ZiraPHP\Core\Routing\Route;
use ZiraPHP\Tests\Fixtures\HeaderMiddleware;

#[CoversClass(Route::class)]
final class RouteTest extends TestCase
{
    /** @return iterable<string, array{string, string}> */
    public static function paths(): iterable
    {
        yield 'empty' => ['', '/'];
        yield 'root' => ['/', '/'];
        yield 'no leading slash' => ['users', '/users'];
        yield 'trailing slash' => ['/users/', '/users'];
        yield 'many slashes' => ['//users//', '/users'];
    }

    #[DataProvider('paths')]
    public function testNormalizePath(string $input, string $expected): void
    {
        self::assertSame($expected, Route::normalizePath($input));
    }

    public function testGettersAndFluentSetters(): void
    {
        $handler = static fn (): string => 'x';
        $middleware = new HeaderMiddleware();
        $route = new Route(['get', 'POST', 'get'], 'users/', $handler, ['first']);

        self::assertSame(['GET', 'POST'], $route->getMethods());
        self::assertSame('/users', $route->getPath());
        self::assertSame($handler, $route->getHandler());
        self::assertNull($route->getName());

        self::assertSame($route, $route->name('users.index')->middleware($middleware, 'last'));
        self::assertSame('users.index', $route->getName());
        self::assertSame(['first', $middleware, 'last'], $route->getMiddleware());
    }

    public function testNeedsAMethod(): void
    {
        $this->expectException(InvalidArgumentException::class);

        new Route([], '/', 'handler');
    }

    public function testHeadIsAllowedWhenGetIs(): void
    {
        $route = new Route(['GET'], '/', 'h');

        self::assertTrue($route->allowsMethod('get'));
        self::assertTrue($route->allowsMethod('HEAD'));
        self::assertFalse($route->allowsMethod('POST'));
        self::assertFalse((new Route(['POST'], '/', 'h'))->allowsMethod('HEAD'));
    }

    public function testMatchesStaticPaths(): void
    {
        $route = new Route(['GET'], '/about.html', 'h');

        self::assertSame([], $route->matchPath('/about.html'));
        self::assertNull($route->matchPath('/aboutXhtml'));
        self::assertNull($route->matchPath('/about.html/more'));
    }

    public function testMatchesAndDecodesParameters(): void
    {
        $route = new Route(['GET'], '/files/{folder}/{name}', 'h');

        self::assertSame(['folder' => 'a b', 'name' => 'x/y.txt'], $route->matchPath('/files/a%20b/x%2Fy.txt'));
        self::assertNull($route->matchPath('/files/a'));
    }

    public function testConstraintsIncludingQuantifiers(): void
    {
        $route = new Route(['GET'], '/archive/{year:\d{4}}/{slug:[a-z-]+}', 'h');

        self::assertSame(['year' => '2026', 'slug' => 'hello-world'], $route->matchPath('/archive/2026/hello-world'));
        self::assertNull($route->matchPath('/archive/26/hello-world'));
        self::assertNull($route->matchPath('/archive/2026/Hello'));
    }

    public function testDuplicateParameterIsRejected(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('uses parameter "id" twice');

        new Route(['GET'], '/{id}/{id}', 'h');
    }

    public function testInvalidConstraintIsRejected(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('invalid pattern "(["');

        new Route(['GET'], '/{id:([}', 'h');
    }

    public function testGeneratePathEncodesAndAddsQuery(): void
    {
        $route = new Route(['GET'], '/users/{id:\d+}/files/{name}', 'h');

        self::assertSame(
            '/users/7/files/a%20b%2Fc?tab=raw&page=2',
            $route->generatePath(['id' => 7, 'name' => 'a b/c', 'tab' => 'raw', 'page' => 2]),
        );
        self::assertSame('/', (new Route(['GET'], '/', 'h'))->generatePath());
    }

    public function testGeneratePathNeedsEveryParameter(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Missing parameter "id" for route "user.show"');

        (new Route(['GET'], '/users/{id}', 'h'))->name('user.show')->generatePath();
    }

    public function testGeneratePathChecksConstraints(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Parameter "id" = "abc" does not match "\d+"');

        (new Route(['GET'], '/users/{id:\d+}', 'h'))->generatePath(['id' => 'abc']);
    }

    public function testDefaultConstraintRejectsEmptyValues(): void
    {
        $this->expectException(InvalidArgumentException::class);

        (new Route(['GET'], '/{name}', 'h'))->generatePath(['name' => '']);
    }
}
