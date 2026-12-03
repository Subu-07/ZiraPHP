<?php

declare(strict_types=1);

namespace ZiraPHP\Interfaces\IO;

use Psr\Http\Message\StreamInterface as PsrStreamInterface;

/**
 * Framework stream contract.
 *
 * ZiraPHP streams are PSR-7 streams. Components that produce streams
 * outside HTTP (files, queues, AI output) implement this interface so they
 * can be passed straight into a response body.
 */
interface StreamInterface extends PsrStreamInterface
{
}
