<?php

declare(strict_types=1);

namespace TefIP\Tests\Internal;

use JsonException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use TefIP\Exception\ValidationException;
use TefIP\Internal\JsonCodec;
use TefIP\Money;

final class JsonCodecTest extends TestCase
{
    private string|false $serializePrecision = false;

    protected function setUp(): void
    {
        $this->serializePrecision = \ini_get('serialize_precision');
        ini_set('serialize_precision', '17');
    }

    protected function tearDown(): void
    {
        ini_set('serialize_precision', (string) $this->serializePrecision);
    }

    /**
     * @return iterable<string, array{float, string}>
     */
    public static function amounts(): iterable
    {
        yield '10.5' => [Money::toChargeAmount(10.5, 'amount'), '{"amount":10.5}'];
        yield '0.1 + 0.2' => [Money::toChargeAmount(0.1 + 0.2, 'amount'), '{"amount":0.3}'];
        yield '2.68' => [Money::toChargeAmount(2.68, 'amount'), '{"amount":2.68}'];
        yield '2.67' => [Money::toChargeAmount(2.67, 'amount'), '{"amount":2.67}'];
        yield '300' => [Money::toChargeAmount(300, 'amount'), '{"amount":300.0}'];
    }

    #[Test]
    #[DataProvider('amounts')]
    public function encodesAmountsWithoutPrecisionNoiseWhateverTheIniSays(float $amount, string $expected): void
    {
        self::assertSame($expected, JsonCodec::encode(['amount' => $amount]));
    }

    #[Test]
    public function restoresTheSerializePrecisionAfterEncoding(): void
    {
        JsonCodec::encode(['amount' => 1.5]);

        self::assertSame('17', \ini_get('serialize_precision'));
    }

    #[Test]
    public function keepsUnicodeAndSlashesReadable(): void
    {
        self::assertSame('{"text":"Balcão/1"}', JsonCodec::encode(['text' => 'Balcão/1']));
    }

    #[Test]
    public function throwsValidationExceptionWhenTheValueCannotBeEncoded(): void
    {
        $this->expectException(ValidationException::class);

        JsonCodec::encode(['total' => \NAN]);
    }

    #[Test]
    public function throwsValidationExceptionForInvalidUtf8(): void
    {
        $this->expectException(ValidationException::class);

        JsonCodec::encode(['text' => "\xB1\x31"]);
    }

    #[Test]
    public function decodesObjectsAsArrays(): void
    {
        self::assertSame(['a' => [1, 2], 'b' => null], JsonCodec::decode('{"a":[1,2],"b":null}'));
    }

    #[Test]
    public function throwsJsonExceptionForMalformedJson(): void
    {
        $this->expectException(JsonException::class);

        JsonCodec::decode('{"nsu":');
    }
}
