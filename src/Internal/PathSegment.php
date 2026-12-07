<?php

declare(strict_types=1);

namespace TefIP\Internal;

use TefIP\Exception\ValidationException;

final class PathSegment
{
    private const PLAIN = "/^[A-Za-z0-9\\-._~!$&'()*+,;=:@]+\\z/";
    private const DOT_SEGMENTS = ['.', '..'];

    private function __construct() {}

    public static function plain(string $value, string $field): string
    {
        if (preg_match(self::PLAIN, $value) === 1 && !\in_array($value, self::DOT_SEGMENTS, true)) {
            return $value;
        }

        throw new ValidationException(\sprintf('%s must be non-empty, without spaces, accents, / ? # or %%', $field));
    }

    public static function encoded(string $value, string $field): string
    {
        if ($value !== '' && !\in_array($value, self::DOT_SEGMENTS, true)) {
            return rawurlencode($value);
        }

        throw new ValidationException(\sprintf('%s must be non-empty and not "." or ".."', $field));
    }

    public static function saleEntryId(string $value): string
    {
        if ($value === 'clear') {
            throw new ValidationException('id must not be "clear": that path removes every entry of the sale');
        }

        return self::plain($value, 'id');
    }
}
