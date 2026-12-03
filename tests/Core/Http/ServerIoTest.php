<?php

declare(strict_types=1);

namespace ZiraPHP\Tests\Core\Http;

use Nyholm\Psr7\Response;
use Nyholm\Psr7\Stream;
use PHPUnit\Framework\Attributes\BackupGlobals;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use ZiraPHP\Core\Http\ResponseEmitter;
use ZiraPHP\Core\Http\ServerRequestFactory;

#[CoversClass(ResponseEmitter::class)]
#[CoversClass(ServerRequestFactory::class)]
final class ServerIoTest extends TestCase
{
    #[BackupGlobals(true)]
    public function testServerRequestFromGlobals(): void
    {
        $_SERVER['REQUEST_METHOD'] = 'POST';
        $_SERVER['REQUEST_URI'] = '/users/5?tab=info';
        $_SERVER['HTTP_HOST'] = 'example.test';
        $_SERVER['QUERY_STRING'] = 'tab=info';
        $_GET = ['tab' => 'info'];

        $request = (new ServerRequestFactory())->fromGlobals();

        self::assertSame('POST', $request->getMethod());
        self::assertSame('/users/5', $request->getUri()->getPath());
        self::assertSame('example.test', $request->getUri()->getHost());
        self::assertSame(['tab' => 'info'], $request->getQueryParams());
    }

    public function testEmitsTheBodyInChunks(): void
    {
        $this->expectOutputString('hello world');

        (new ResponseEmitter(3))->emit(new Response(200, ['X-A' => 'b'], 'hello world'));
    }

    public function testEmitsFromAPartlyReadBody(): void
    {
        $body = Stream::create('abc');
        $body->read(2);
        $this->expectOutputString('abc');

        (new ResponseEmitter())->emit(new Response(200, [], $body));
    }

    public function testCanSkipTheBody(): void
    {
        $this->expectOutputString('');

        (new ResponseEmitter())->emit(new Response(200, [], 'hidden'), true);
    }
}
