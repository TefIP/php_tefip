<?php

declare(strict_types=1);

namespace TefIP\Transport;

final readonly class TransportResponse
{
    /**
     * @param iterable<string> $body
     */
    public function __construct(
        public int $status,
        public iterable $body,
    ) {}
}
