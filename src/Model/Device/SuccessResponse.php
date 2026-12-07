<?php

declare(strict_types=1);

namespace TefIP\Model\Device;

use TefIP\Internal\JsonObject;

final readonly class SuccessResponse
{
    public function __construct(public string $message) {}

    public static function fromJson(JsonObject $json): self
    {
        return new self($json->string('message'));
    }
}
