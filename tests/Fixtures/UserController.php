<?php

declare(strict_types=1);

namespace ZiraPHP\Tests\Fixtures;

use Psr\Http\Message\ServerRequestInterface;

final class UserController
{
    public function __construct(private readonly GreeterInterface $greeter)
    {
    }

    /** @return array{id: int, greeting: string, path: string} */
    public function show(ServerRequestInterface $request, int $id): array
    {
        return ['id' => $id, 'greeting' => $this->greeter->greet('user'), 'path' => $request->getUri()->getPath()];
    }

    public static function version(): string
    {
        return 'v1';
    }
}
