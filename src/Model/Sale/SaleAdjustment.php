<?php

declare(strict_types=1);

namespace TefIP\Model\Sale;

use JsonSerializable;
use stdClass;
use TefIP\Internal\JsonFields;
use TefIP\Internal\JsonObject;

final readonly class SaleAdjustment implements JsonSerializable
{
    public function __construct(
        public string $id,
        public float $value,
        public ?string $description = null,
        public ?string $additionalInfo = null,
    ) {}

    public static function fromJson(JsonObject $json): self
    {
        return new self(
            id: $json->string('id'),
            value: $json->float('value'),
            description: $json->nullableString('description'),
            additionalInfo: $json->nullableString('additionalInfo'),
        );
    }

    public function jsonSerialize(): stdClass
    {
        return JsonFields::present([
            'id' => $this->id,
            'description' => $this->description,
            'value' => $this->value,
            'additionalInfo' => $this->additionalInfo,
        ]);
    }
}
