<?php

declare(strict_types=1);

namespace TefIP;

use TefIP\Exception\ValidationException;

final class Money
{
    private const LARGEST_AMOUNT = 1e15;

    private function __construct() {}

    public static function toChargeAmount(float $value, string $field): float
    {
        [$cents, $rest] = self::splitCents($value, $field);
        if ($value > 0 && $cents > 0 && $rest === 0) {
            return $cents / 100.0;
        }

        throw new ValidationException(\sprintf('%s must be a positive BRL amount with at most 2 decimals', $field));
    }

    /**
     * @return array{int, int}
     */
    private static function splitCents(float $value, string $field): array
    {
        if (!is_finite($value) || abs($value) >= self::LARGEST_AMOUNT) {
            throw new ValidationException(\sprintf('%s must be a finite BRL amount below 1e15', $field));
        }
        [$integer, $fraction] = explode('.', \sprintf('%.8F', abs($value)));

        return [(int) ($integer . substr($fraction, 0, 2)), (int) substr($fraction, 2)];
    }
}
