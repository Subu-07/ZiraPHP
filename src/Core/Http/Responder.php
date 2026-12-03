<?php

declare(strict_types=1);

namespace ZiraPHP\Core\Http;

use JsonSerializable;
use Psr\Http\Message\ResponseFactoryInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\StreamFactoryInterface;
use Stringable;
use UnexpectedValueException;

/** Builds common PSR-7 responses. Headers passed in override the defaults. */
final class Responder
{
    public function __construct(
        private readonly ResponseFactoryInterface $responseFactory,
        private readonly StreamFactoryInterface $streamFactory,
    ) {
    }

    /** @param array<string, string|list<string>> $headers */
    public function text(string $text, int $status = 200, array $headers = []): ResponseInterface
    {
        return $this->create($status, $text, ['Content-Type' => 'text/plain; charset=utf-8', ...$headers]);
    }

    /** @param array<string, string|list<string>> $headers */
    public function html(string $html, int $status = 200, array $headers = []): ResponseInterface
    {
        return $this->create($status, $html, ['Content-Type' => 'text/html; charset=utf-8', ...$headers]);
    }

    /**
     * @param array<string, string|list<string>> $headers
     * @throws \JsonException When $data cannot be encoded.
     */
    public function json(
        mixed $data,
        int $status = 200,
        array $headers = [],
        int $flags = JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE,
    ): ResponseInterface {
        // JSON_THROW_ON_ERROR means json_encode() never returns false here.
        $body = (string) json_encode($data, $flags | JSON_THROW_ON_ERROR);

        return $this->create($status, $body, ['Content-Type' => 'application/json', ...$headers]);
    }

    public function redirect(string $uri, int $status = 302): ResponseInterface
    {
        return $this->create($status, '', ['Location' => $uri]);
    }

    public function empty(int $status = 204): ResponseInterface
    {
        return $this->create($status, '', []);
    }

    /**
     * Turn a handler's return value into a response: responses pass through,
     * null is 204, strings are HTML, arrays and JsonSerializable are JSON.
     */
    public function fromValue(mixed $value): ResponseInterface
    {
        return match (true) {
            $value instanceof ResponseInterface => $value,
            $value === null => $this->empty(),
            is_string($value) => $this->html($value),
            $value instanceof Stringable => $this->html($value->__toString()),
            is_array($value), $value instanceof JsonSerializable => $this->json($value),
            default => throw new UnexpectedValueException(sprintf(
                'A route handler returned %s; return a response, string, array, JsonSerializable or null.',
                get_debug_type($value),
            )),
        };
    }

    /** @param array<string, string|list<string>> $headers */
    private function create(int $status, string $body, array $headers): ResponseInterface
    {
        $response = $this->responseFactory
            ->createResponse($status)
            ->withBody($this->streamFactory->createStream($body));

        foreach ($headers as $name => $value) {
            $response = $response->withHeader($name, $value);
        }

        return $response;
    }
}
