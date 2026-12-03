<?php

declare(strict_types=1);

namespace ZiraPHP\Core\Http;

use Psr\Http\Message\ResponseInterface;

/** Sends a PSR-7 response through the PHP SAPI. */
final class ResponseEmitter
{
    public function __construct(private readonly int $chunkSize = 8192)
    {
    }

    public function emit(ResponseInterface $response, bool $withoutBody = false): void
    {
        if (!headers_sent()) {
            $this->emitHeaders($response);
        }

        if ($withoutBody) {
            return;
        }

        $body = $response->getBody();
        if ($body->isSeekable()) {
            $body->rewind();
        }

        while (!$body->eof()) {
            echo $body->read(max(1, $this->chunkSize));
        }
    }

    private function emitHeaders(ResponseInterface $response): void
    {
        $status = $response->getStatusCode();
        header(
            rtrim(sprintf('HTTP/%s %d %s', $response->getProtocolVersion(), $status, $response->getReasonPhrase())),
            true,
            $status,
        );

        foreach ($response->getHeaders() as $name => $values) {
            // PHP turns numeric array keys into ints, so a header named "123" arrives as an int.
            $name = (string) $name;
            $replace = strtolower($name) !== 'set-cookie';
            foreach ($values as $value) {
                header($name . ': ' . $value, $replace);
                $replace = false;
            }
        }
    }
}
