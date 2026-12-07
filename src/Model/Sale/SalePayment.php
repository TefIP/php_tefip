<?php

declare(strict_types=1);

namespace TefIP\Model\Sale;

use JsonSerializable;
use stdClass;
use TefIP\Enum\SalePaymentType;
use TefIP\Internal\JsonFields;
use TefIP\Internal\JsonObject;

final readonly class SalePayment implements JsonSerializable
{
    public function __construct(
        public string $id,
        public float $value,
        public SalePaymentType $tPag = SalePaymentType::Unknown,
        public ?string $description = null,
        public ?string $additionalInfo = null,
    ) {}

    public static function fromJson(JsonObject $json): self
    {
        return new self(
            id: $json->string('id'),
            value: $json->float('value'),
            tPag: SalePaymentType::from($json->string('tPag')),
            description: $json->nullableString('description'),
            additionalInfo: $json->nullableString('additionalInfo'),
        );
    }

    public function jsonSerialize(): stdClass
    {
        return JsonFields::present([
            'id' => $this->id,
            'tPag' => $this->tPag->value,
            'description' => $this->description,
            'value' => $this->value,
            'additionalInfo' => $this->additionalInfo,
        ]);
    }
}
