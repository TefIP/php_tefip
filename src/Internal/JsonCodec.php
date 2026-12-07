<?php

declare(strict_types=1);

namespace TefIP\Internal;

use JsonException;
use TefIP\Exception\ValidationException;

final class JsonCodec
{
    private const ENCODE_FLAGS = \JSON_THROW_ON_ERROR | \JSON_UNESCAPED_SLASHES | \JSON_UNESCAPED_UNICODE | \JSON_PRESERVE_ZERO_FRACTION;

    private function __construct() {}

    public static function encode(mixed $value): string
    {
        $previous = \ini_get('serialize_precision');
        ini_set('serialize_precision', '-1');
        try {
            return json_encode($value, self::ENCODE_FLAGS);
        } catch (JsonException $exception) {
            throw new ValidationException('The request body must be valid UTF-8 with finite numbers', 0, $exception);
        } finally {
            ini_set('serialize_precision', (string) $previous);
        }
    }

    /**
     * @throws JsonException
     */
    public static function decode(string $json): mixed
    {
        return json_decode($json, true, 512, \JSON_THROW_ON_ERROR);
    }
}
