<?php

declare(strict_types=1);

namespace TefIP\Internal;

use stdClass;

final class PrintContent
{
    private function __construct() {}

    /**
     * @param list<array<string, mixed>> $content
     * @return list<stdClass>
     */
    public static function toJson(array $content): array
    {
        return array_map(static fn(array $block): stdClass => (object) $block, $content);
    }
}
