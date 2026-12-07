<?php

declare(strict_types=1);

namespace TefIP\Testing\EndToEnd;

use PHPUnit\Framework\Assert;
use TefIP\TefIP;

final class RealServer
{
    public const URL_VARIABLE = 'TEFIP_E2E_URL';
    public const USERNAME_VARIABLE = 'TEFIP_E2E_USERNAME';
    public const PASSWORD_VARIABLE = 'TEFIP_E2E_PASSWORD';
    public const PRODUCTION_PORT = 9050;
    public const TIMEOUT = 10.0;

    private function __construct() {}

    public static function url(): ?string
    {
        $url = getenv(self::URL_VARIABLE);
        if (!\is_string($url) || $url === '') {
            return null;
        }
        Assert::assertNotSame(self::PRODUCTION_PORT, parse_url($url, \PHP_URL_PORT), 'The end-to-end suite never runs against port 9050');

        return $url;
    }

    public static function client(): TefIP
    {
        return new TefIP(
            baseUrl: (string) self::url(),
            username: self::variable(self::USERNAME_VARIABLE),
            password: self::variable(self::PASSWORD_VARIABLE),
            timeout: self::TIMEOUT,
        );
    }

    public static function anonymousClient(): TefIP
    {
        return new TefIP(baseUrl: (string) self::url(), timeout: self::TIMEOUT);
    }

    private static function variable(string $name): string
    {
        $value = getenv($name);

        return \is_string($value) ? $value : '';
    }
}
