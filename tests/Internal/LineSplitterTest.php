<?php

declare(strict_types=1);

namespace TefIP\Tests\Internal;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use TefIP\Internal\LineSplitter;

final class LineSplitterTest extends TestCase
{
    #[Test]
    public function joinsLinesSplitAcrossChunksAndDropsCarriageReturns(): void
    {
        $lines = iterator_to_array(LineSplitter::split(['a', "b\r\nc\n", "\nd"]), false);

        self::assertSame(['ab', 'c', '', 'd'], $lines);
    }

    #[Test]
    public function returnsNothingForAnEmptyBody(): void
    {
        self::assertSame([], iterator_to_array(LineSplitter::split([]), false));
    }
}
