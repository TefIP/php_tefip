<?php

declare(strict_types=1);

namespace TefIP\Internal;

use TefIP\Exception\ValidationException;

final class CallerName
{
    private const PATTERN = '/^[A-Za-z0-9 ._-]{1,64}\z/';

    private function __construct() {}

    /**
     * @return array<string, string>
     */
    public static function header(?string $callerName): array
    {
        if ($callerName === null) {
            return [];
        }
        if (preg_match(self::PATTERN, $callerName) === 1) {
            return ['X-Caller-Name' => $callerName];
        }

        throw new ValidationException('callerName must be 1 to 64 characters of A-Z a-z 0-9 space . _ -');
    }
}
