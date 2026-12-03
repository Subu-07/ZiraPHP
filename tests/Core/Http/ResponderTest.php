<?php

declare(strict_types=1);

namespace ZiraPHP\Tests\Core\Http;

use ArrayObject;
use JsonException;
use JsonSerializable;
use Nyholm\Psr7\Factory\Psr17Factory;
use Nyholm\Psr7\Response;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Stringable;
use UnexpectedValueException;
use ZiraPHP\Core\Http\Responder;

#[CoversClass(Responder::class)]
final class ResponderTest extends TestCase
{
    private Responder $responder;

    protected function setUp(): void
    {
        $factory = new Psr17Factory();
        $this->responder = new Responder($factory, $factory);
    }

    public function testText(): void
    {
        $response = $this->responder->text('plain', 201, ['X-Id' => '9']);

        self::assertSame(201, $response->getStatusCode());
        self::assertSame('plain', (string) $response->getBody());
        self::assertSame('text/plain; charset=utf-8', $response->getHeaderLine('Content-Type'));
        self::assertSame('9', $response->getHeaderLine('X-Id'));
    }

    public function testHtmlHeadersOverrideDefaultsCaseInsensitively(): void
    {
        $response = $this->responder->html('<p>x</p>', 200, ['content-type' => 'application/xhtml+xml']);

        self::assertSame('application/xhtml+xml', $response->getHeaderLine('Content-Type'));
        self::assertSame('<p>x</p>', (string) $response->getBody());
    }

    public function testJson(): void
    {
        $response = $this->responder->json(['path' => '/a/b', 'name' => 'Zoë'], 422);

        self::assertSame(422, $response->getStatusCode());
        self::assertSame('application/json', $response->getHeaderLine('Content-Type'));
        self::assertSame('{"path":"/a/b","name":"Zoë"}', (string) $response->getBody());
    }

    public function testJsonThrowsOnUnencodableData(): void
    {
        $this->expectException(JsonException::class);

        $this->responder->json(NAN);
    }

    public function testRedirect(): void
    {
        $response = $this->responder->redirect('/login', 303);

        self::assertSame(303, $response->getStatusCode());
        self::assertSame('/login', $response->getHeaderLine('Location'));
    }

    public function testEmpty(): void
    {
        $response = $this->responder->empty();

        self::assertSame(204, $response->getStatusCode());
        self::assertSame('', (string) $response->getBody());
    }

    public function testFromValue(): void
    {
        $existing = new Response(418);
        self::assertSame($existing, $this->responder->fromValue($existing));
        self::assertSame(204, $this->responder->fromValue(null)->getStatusCode());
        self::assertSame('hi', (string) $this->responder->fromValue('hi')->getBody());

        $stringable = new class () implements Stringable {
            public function __toString(): string
            {
                return 'stringable';
            }
        };
        self::assertSame('stringable', (string) $this->responder->fromValue($stringable)->getBody());

        self::assertSame('[1,2]', (string) $this->responder->fromValue([1, 2])->getBody());

        $serializable = new class () implements JsonSerializable {
            public function jsonSerialize(): mixed
            {
                return ['ok' => true];
            }
        };
        self::assertSame('{"ok":true}', (string) $this->responder->fromValue($serializable)->getBody());
    }

    public function testFromValueRejectsOtherTypes(): void
    {
        $this->expectException(UnexpectedValueException::class);
        $this->expectExceptionMessage('returned ArrayObject');

        $this->responder->fromValue(new ArrayObject());
    }
}
