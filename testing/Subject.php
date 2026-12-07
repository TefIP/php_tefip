<?php

declare(strict_types=1);

namespace TefIP\Testing;

use TefIP\TefIP;
use TefIP\Testing\Fake\FakeTransport;

final class Subject
{
    public const BASE_URL = 'http://127.0.0.1:9050';

    private function __construct() {}

    /**
     * @param array<string, string> $headers
     */
    public static function tefip(
        FakeTransport $transport,
        string $baseUrl = self::BASE_URL,
        ?string $username = null,
        ?string $password = null,
        array $headers = [],
        ?float $timeout = null,
    ): TefIP {
        return new TefIP(
            baseUrl: $baseUrl,
            username: $username,
            password: $password,
            headers: $headers,
            timeout: $timeout,
            transport: $transport,
        );
    }
}
