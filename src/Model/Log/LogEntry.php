<?php

declare(strict_types=1);

namespace TefIP\Model\Log;

use DateTimeImmutable;
use TefIP\Enum\LogLevel;
use TefIP\Enum\LogSource;
use TefIP\Internal\JsonObject;

final readonly class LogEntry
{
    public function __construct(
        public int $id,
        public LogLevel $level,
        public LogSource $source,
        public string $message,
        public ?string $details,
        public DateTimeImmutable $createdAt,
    ) {}

    public static function fromJson(JsonObject $json): self
    {
        return new self(
            id: $json->int('id'),
            level: LogLevel::from($json->string('level')),
            source: LogSource::from($json->string('source')),
            message: $json->string('message'),
            details: $json->nullableString('details'),
            createdAt: $json->unixTime('createdAt'),
        );
    }
}
