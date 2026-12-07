<?php

declare(strict_types=1);

namespace TefIP\Model\Device;

use TefIP\Internal\JsonObject;

final readonly class Status
{
    public function __construct(
        public string $status,
        public int $uptimeSeconds,
        public string $startedAt,
    ) {}

    public static function fromJson(JsonObject $json): self
    {
        return new self($json->string('status'), $json->int('uptimeSeconds'), $json->string('startedAt'));
    }
}
