<?php

declare(strict_types=1);

namespace TefIP\Tests;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use TefIP\Exception\ValidationException;
use TefIP\Money;
use TefIP\Testing\Locale\NumericLocale;

final class MoneyTest extends TestCase
{
    /**
     * @return iterable<string, array{float, float}>
     */
    public static function acceptedChargeAmounts(): iterable
    {
        yield '10.15' => [10.15, 10.15];
        yield '0.1 + 0.2' => [0.1 + 0.2, 0.3];
        yield '123456789.12' => [123456789.12, 123456789.12];
        yield '0.01' => [0.01, 0.01];
        yield '300' => [300.0, 300.0];
    }

    /**
     * @return iterable<string, array{float}>
     */
    public static function refusedChargeAmounts(): iterable
    {
        yield '2.665' => [2.665];
        yield '10.001' => [10.001];
        yield '0' => [0.0];
        yield '-1' => [-1.0];
        yield 'NAN' => [\NAN];
        yield 'INF' => [\INF];
        yield '1e21' => [1e21];
        yield '0.000000001' => [0.000000001];
    }

    #[Test]
    #[DataProvider('acceptedChargeAmounts')]
    public function returnsTheChargeAmountWithTwoDecimals(float $value, float $expected): void
    {
        self::assertSame($expected, Money::toChargeAmount($value, 'amount'));
    }

    #[Test]
    #[DataProvider('acceptedChargeAmounts')]
    public function readsTheAmountTheSameWayUnderACommaDecimalLocale(float $value, float $expected): void
    {
        $locale = NumericLocale::useCommaDecimal();
        try {
            self::assertSame($expected, Money::toChargeAmount($value, 'amount'));
        } finally {
            $locale->restore();
        }
    }

    #[Test]
    #[DataProvider('refusedChargeAmounts')]
    public function throwsValidationExceptionForAnAmountThatCannotBeCharged(float $value): void
    {
        $this->expectException(ValidationException::class);

        Money::toChargeAmount($value, 'amount');
    }

    #[Test]
    public function namesTheFieldAndTheExpectedShapeWithoutTheReceivedValue(): void
    {
        try {
            Money::toChargeAmount(10.001, 'payload.amount');
            self::fail('The amount was accepted');
        } catch (ValidationException $exception) {
            self::assertStringContainsString('payload.amount', $exception->getMessage());
            self::assertStringContainsString('at most 2 decimals', $exception->getMessage());
            self::assertStringNotContainsString('10.001', $exception->getMessage());
        }
    }
}
