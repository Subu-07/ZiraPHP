<?php

declare(strict_types=1);

namespace ZiraPHP\Core\Http\Exception;

use RuntimeException;
use Throwable;

/**
 * Throw from a handler or middleware to answer with an HTTP error status.
 * Extend it for application-specific errors.
 *
 * @api
 */
class HttpException extends RuntimeException
{
    /** @param array<string, string|list<string>> $headers */
    public function __construct(
        private readonly int $statusCode,
        string $message = '',
        private readonly array $headers = [],
        ?Throwable $previous = null,
    ) {
        parent::__construct($message, 0, $previous);
    }

    public static function notFound(?Throwable $previous = null): self
    {
        return new self(404, 'Not Found', [], $previous);
    }

    /** @param list<string> $allowedMethods */
    public static function methodNotAllowed(array $allowedMethods, ?Throwable $previous = null): self
    {
        return new self(405, 'Method Not Allowed', ['Allow' => implode(', ', $allowedMethods)], $previous);
    }

    public function getStatusCode(): int
    {
        return $this->statusCode;
    }

    /** @return array<string, string|list<string>> */
    public function getHeaders(): array
    {
        return $this->headers;
    }
}
