<?php

declare(strict_types=1);

namespace TefIP\Internal;

use JsonSerializable;
use TefIP\Transport\HttpMethod;

final readonly class Call
{
    public const JSON = 'application/json';

    /**
     * @param array<string, string|int|bool|null> $query
     * @param array<string, string> $headers
     */
    public function __construct(
        public HttpMethod $method,
        public string $path,
        public array $query = [],
        public array $headers = [],
        public ?string $body = null,
        public string $contentType = self::JSON,
        public bool $movesMoney = false,
        public bool $waitsForPerson = false,
    ) {}

    /**
     * @param JsonSerializable|list<mixed>|null $body
     * @param array<string, string> $headers
     */
    public static function json(
        HttpMethod $method,
        string $path,
        JsonSerializable|array|null $body = null,
        array $headers = [],
        bool $movesMoney = false,
        bool $waitsForPerson = false,
    ): self {
        return new self(
            method: $method,
            path: $path,
            headers: $headers,
            body: $body === null ? null : JsonCodec::encode($body),
            movesMoney: $movesMoney,
            waitsForPerson: $waitsForPerson,
        );
    }

    public function queryString(): string
    {
        $present = array_filter($this->query, static fn(mixed $value): bool => $value !== null);
        $query = http_build_query(array_map(self::queryValue(...), $present), '', '&', \PHP_QUERY_RFC3986);

        return $query === '' ? '' : '?' . $query;
    }

    private static function queryValue(string|int|bool $value): string
    {
        if (\is_bool($value)) {
            return $value ? 'true' : 'false';
        }

        return (string) $value;
    }
}
