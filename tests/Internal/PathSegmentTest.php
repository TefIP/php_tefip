<?php

declare(strict_types=1);

namespace TefIP\Tests\Internal;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use TefIP\Exception\ValidationException;
use TefIP\Internal\PathSegment;

final class PathSegmentTest extends TestCase
{
    /**
     * @return iterable<string, array{string}>
     */
    public static function unaddressableReferenceIds(): iterable
    {
        yield 'empty' => [''];
        yield 'space' => ['PDV 1'];
        yield 'slash' => ['a/b'];
        yield 'question mark' => ['a?b'];
        yield 'hash' => ['a#b'];
        yield 'percent' => ['a%b'];
        yield 'accent' => ['Balcão'];
        yield 'dot' => ['.'];
        yield 'dot dot' => ['..'];
        yield 'trailing line feed' => ["PDV-1\n"];
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function encodedReferenceIds(): iterable
    {
        yield 'space and slash' => ['Mesa 12/A', 'Mesa%2012%2FA'];
        yield 'accent' => ['Balcão', 'Balc%C3%A3o'];
        yield 'plain' => ['PDV-1', 'PDV-1'];
    }

    #[Test]
    public function returnsAPlainSegmentWithTheCharactersThePathAccepts(): void
    {
        self::assertSame("PDV-1_a.b~c:d@e!f\$g&h'i(j)k*l+m,n;o=p", PathSegment::plain("PDV-1_a.b~c:d@e!f\$g&h'i(j)k*l+m,n;o=p", 'referenceId'));
    }

    #[Test]
    #[DataProvider('unaddressableReferenceIds')]
    public function throwsValidationExceptionForAPlainSegmentThatNeedsEncoding(string $value): void
    {
        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('referenceId must be non-empty, without spaces, accents, / ? # or %');

        PathSegment::plain($value, 'referenceId');
    }

    #[Test]
    #[DataProvider('encodedReferenceIds')]
    public function percentEncodesAnEncodedSegment(string $value, string $expected): void
    {
        self::assertSame($expected, PathSegment::encoded($value, 'referenceId'));
    }

    #[Test]
    #[DataProvider('dotOrEmptySegments')]
    public function throwsValidationExceptionForAnEncodedSegmentThatIsEmptyOrADotSegment(string $value): void
    {
        $this->expectException(ValidationException::class);

        PathSegment::encoded($value, 'referenceId');
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function dotOrEmptySegments(): iterable
    {
        yield 'empty' => [''];
        yield 'dot' => ['.'];
        yield 'dot dot' => ['..'];
    }

    #[Test]
    public function throwsValidationExceptionForTheSaleEntryIdClear(): void
    {
        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('id must not be "clear"');

        PathSegment::saleEntryId('clear');
    }

    #[Test]
    public function returnsAValidSaleEntryId(): void
    {
        self::assertSame('item-1', PathSegment::saleEntryId('item-1'));
    }

    #[Test]
    public function throwsValidationExceptionForASaleEntryIdThatNeedsEncoding(): void
    {
        $this->expectException(ValidationException::class);

        PathSegment::saleEntryId('a b');
    }
}
