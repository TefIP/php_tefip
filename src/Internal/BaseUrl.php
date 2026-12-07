<?php

declare(strict_types=1);

namespace TefIP\Internal;

use TefIP\Exception\ValidationException;

final class BaseUrl
{
    private const SCHEMES = ['http', 'https'];

    private function __construct() {}

    public static function normalize(string $baseUrl): string
    {
        $parts = parse_url($baseUrl);
        $valid = \is_array($parts)
            && \in_array(strtolower($parts['scheme'] ?? ''), self::SCHEMES, true)
            && ($parts['host'] ?? '') !== ''
            && !isset($parts['user'])
            && !isset($parts['query'])
            && !isset($parts['fragment']);
        if ($valid) {
            return rtrim($baseUrl, '/');
        }

        throw new ValidationException('baseUrl must be an http or https URL with a host and no credentials, query or fragment');
    }
}
