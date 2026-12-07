<?php

declare(strict_types=1);

namespace TefIP\Internal;

use TefIP\Exception\ValidationException;

final class RequestHeaders
{
    private const NAME = '/^[A-Za-z0-9!#$%&\'*+.^_`|~-]+\z/';
    private const VALUE = '/^[^\r\n\0]*\z/';

    private function __construct() {}

    /**
     * @param array<string, string> $headers
     * @return array<string, string>
     */
    public static function build(?string $username, #[\SensitiveParameter] ?string $password, array $headers): array
    {
        foreach ($headers as $name => $value) {
            self::check((string) $name, $value);
        }

        return [...self::authorization($username, $password), ...$headers];
    }

    /**
     * @return array<string, string>
     */
    private static function authorization(?string $username, #[\SensitiveParameter] ?string $password): array
    {
        if ($username === null || $username === '' || $password === null || $password === '') {
            return [];
        }

        return ['Authorization' => 'Basic ' . base64_encode($username . ':' . $password)];
    }

    private static function check(string $name, string $value): void
    {
        if (preg_match(self::NAME, $name) === 1 && preg_match(self::VALUE, $value) === 1) {
            return;
        }

        throw new ValidationException('headers must have token names and values without line breaks');
    }
}
