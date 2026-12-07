<?php

declare(strict_types=1);

namespace TefIP\Model\Ask;

use TefIP\Internal\JsonObject;

final readonly class Answer
{
    public function __construct(
        public int $id,
        public string $value,
        public string $displayValue,
    ) {}

    public static function fromJson(JsonObject $json): self
    {
        $value = $json->string('value');

        return new self($json->int('id'), $value, $json->nullableString('displayValue') ?? $value);
    }
}
