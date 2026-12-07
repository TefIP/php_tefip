<?php

declare(strict_types=1);

namespace TefIP\Tests\Internal;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use TefIP\Exception\ValidationException;
use TefIP\Internal\CallerName;

final class CallerNameTest extends TestCase
{
    /**
     * @return iterable<string, array{string}>
     */
    public static function refusedCallerNames(): iterable
    {
        yield 'empty' => [''];
        yield '65 characters' => [str_repeat('a', 65)];
        yield 'line feed inside' => ["Caixa\n1"];
        yield 'trailing line feed' => ["Caixa 1\n"];
        yield 'header injection' => ["Caixa\r\nX-Other: 1"];
        yield 'accent' => ['Balcão'];
    }

    #[Test]
    public function returnsNoHeaderWhenThereIsNoCallerName(): void
    {
        self::assertSame([], CallerName::header(null));
    }

    #[Test]
    public function returnsTheXCallerNameHeader(): void
    {
        self::assertSame(['X-Caller-Name' => 'Caixa 1.a_b-c'], CallerName::header('Caixa 1.a_b-c'));
    }

    #[Test]
    public function acceptsSixtyFourCharacters(): void
    {
        self::assertSame(['X-Caller-Name' => str_repeat('a', 64)], CallerName::header(str_repeat('a', 64)));
    }

    #[Test]
    #[DataProvider('refusedCallerNames')]
    public function throwsValidationExceptionForAnInvalidCallerName(string $callerName): void
    {
        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('callerName must be 1 to 64 characters of A-Z a-z 0-9 space . _ -');

        CallerName::header($callerName);
    }
}
