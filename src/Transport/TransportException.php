<?php

declare(strict_types=1);

namespace TefIP\Transport;

use RuntimeException;

final class TransportException extends RuntimeException
{
    public static function timedOut(float $seconds): self
    {
        return new self(\sprintf('Request timed out after %s seconds', $seconds));
    }
}
