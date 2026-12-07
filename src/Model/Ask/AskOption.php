<?php

declare(strict_types=1);

namespace TefIP\Model\Ask;

use JsonSerializable;
use stdClass;
use TefIP\Internal\JsonFields;

final readonly class AskOption implements JsonSerializable
{
    public function __construct(
        public int $id,
        public string $name,
        public ?string $value = null,
    ) {}

    public function jsonSerialize(): stdClass
    {
        return JsonFields::present(['id' => $this->id, 'name' => $this->name, 'value' => $this->value]);
    }
}
