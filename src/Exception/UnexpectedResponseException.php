<?php

declare(strict_types=1);

namespace TefIP\Exception;

use Throwable;
use UnexpectedValueException;

final class UnexpectedResponseException extends UnexpectedValueException implements TefIPException
{
    public function __construct(
        Throwable $previous,
        public readonly bool $outcomeUnknown = false,
    ) {
        parent::__construct('Unexpected response from the terminal: ' . $previous->getMessage(), 0, $previous);
    }
}
