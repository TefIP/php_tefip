<?php

declare(strict_types=1);

namespace TefIP\Resource;

use Generator;
use JsonException;
use TefIP\Exception\UnexpectedResponseException;
use TefIP\Internal\Call;
use TefIP\Internal\JsonCodec;
use TefIP\Internal\JsonObject;
use TefIP\Internal\Requester;
use TefIP\Model\Log\LogEntry;
use TefIP\Model\Log\LogFilter;
use TefIP\Transport\HttpMethod;
use UnexpectedValueException;
use ValueError;

final readonly class LogResource
{
    private const DATA_PREFIX = 'data:';

    public function __construct(private Requester $requester) {}

    /**
     * @return list<LogEntry>
     */
    public function getAll(LogFilter $filter = new LogFilter(), ?string $search = null, ?bool $includeDetails = null, ?float $timeout = null): array
    {
        $query = [...$filter->toQuery(), 'search' => $search, 'includeDetails' => $includeDetails];
        $call = new Call(HttpMethod::Get, '/logs', $query);

        return $this->requester->json($call, $timeout, static fn(mixed $json): array => array_map(LogEntry::fromJson(...), JsonObject::listFrom($json)));
    }

    public function downloadZip(LogFilter $filter = new LogFilter(), ?float $timeout = null): string
    {
        return $this->requester->bytes(new Call(HttpMethod::Get, '/logs/zip/download', $filter->toQuery()), $timeout);
    }

    /**
     * @return Generator<int, LogEntry>
     */
    public function stream(?float $timeout = null): Generator
    {
        foreach ($this->requester->lines(new Call(HttpMethod::Get, '/logs/stream'), $timeout) as $line) {
            if (str_starts_with($line, self::DATA_PREFIX)) {
                yield self::decodeEvent(ltrim(substr($line, \strlen(self::DATA_PREFIX)), ' '));
            }
        }
    }

    private static function decodeEvent(string $data): LogEntry
    {
        try {
            return LogEntry::fromJson(JsonObject::from(JsonCodec::decode($data), 'event'));
        } catch (JsonException|UnexpectedValueException|ValueError $exception) {
            throw new UnexpectedResponseException($exception);
        }
    }
}
