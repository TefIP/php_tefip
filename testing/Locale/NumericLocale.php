<?php

declare(strict_types=1);

namespace TefIP\Testing\Locale;

use RuntimeException;

final class NumericLocale
{
    private const COMMA_DECIMAL_LOCALES = ['pt_BR.UTF-8', 'pt_BR.utf8', 'pt_BR', 'pt-BR', 'Portuguese_Brazil.1252', 'de_DE.UTF-8'];

    private function __construct(private readonly string $previous) {}

    public static function useCommaDecimal(): self
    {
        $previous = setlocale(\LC_NUMERIC, '0');
        if ($previous === false || setlocale(\LC_NUMERIC, self::COMMA_DECIMAL_LOCALES) === false) {
            throw new RuntimeException('No comma decimal locale is installed: install pt_BR.UTF-8');
        }
        if (localeconv()['decimal_point'] !== ',') {
            throw new RuntimeException('The locale did not change the decimal separator to a comma');
        }

        return new self($previous);
    }

    public function restore(): void
    {
        setlocale(\LC_NUMERIC, $this->previous);
    }
}
