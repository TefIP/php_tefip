<?php

declare(strict_types=1);

namespace TefIP\Transport;

final readonly class TransportRequest
{
    /**
     * @param array<string, string> $headers
     */
    public function __construct(
        public HttpMethod $method,
        public string $url,
        public array $headers,
        public ?string $body = null,
        public ?float $timeout = null,
        public bool $timeoutCoversBody = true,
    ) {}
}
