<?php

declare(strict_types=1);

namespace TefIP\Internal;

use stdClass;

final class JsonFields
{
    private function __construct() {}

    /**
     * @param array<string, mixed> $fields
     */
    public static function present(array $fields): stdClass
    {
        return (object) array_filter($fields, static fn(mixed $value): bool => $value !== null);
    }

    /**
     * @param array<string, mixed>|null $map
     */
    public static function map(?array $map): ?stdClass
    {
        return $map === null ? null : (object) $map;
    }
}
