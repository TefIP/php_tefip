<?php

declare(strict_types=1);

namespace TefIP\Internal;

use Generator;

final class LineSplitter
{
    private function __construct() {}

    /**
     * @param iterable<string> $chunks
     * @return Generator<int, string>
     */
    public static function split(iterable $chunks): Generator
    {
        $pending = '';
        foreach ($chunks as $chunk) {
            $lines = explode("\n", $pending . $chunk);
            $pending = (string) array_pop($lines);
            foreach ($lines as $line) {
                yield rtrim($line, "\r");
            }
        }
        if ($pending !== '') {
            yield $pending;
        }
    }
}
