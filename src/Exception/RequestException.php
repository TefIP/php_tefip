<?php

declare(strict_types=1);

namespace TefIP\Exception;

use RuntimeException;
use Throwable;

final class RequestException extends RuntimeException implements TefIPException
{
    public const UNREACHABLE = -1;

    public function __construct(
        string $message,
        public readonly int $statusCode,
        public readonly ?string $rawBody = null,
        public readonly bool $outcomeUnknown = false,
        ?Throwable $previous = null,
    ) {
        parent::__construct($message, $statusCode, $previous);
    }
}
