<?php

declare(strict_types=1);

namespace TefIP\Model\Sale;

use JsonSerializable;
use stdClass;
use TefIP\Internal\JsonFields;
use TefIP\Internal\JsonObject;

final readonly class SaleItem implements JsonSerializable
{
    public function __construct(
        public string $id,
        public string $code,
        public string $description,
        public float $quantity,
        public float $unitPrice,
        public float $total,
        public bool $canceled = false,
        public ?float $discount = null,
        public ?float $addition = null,
        public ?string $additionalInfo = null,
    ) {}

    public static function fromJson(JsonObject $json): self
    {
        return new self(
            id: $json->string('id'),
            code: $json->string('code'),
            description: $json->string('description'),
            quantity: $json->float('quantity'),
            unitPrice: $json->float('unitPrice'),
            total: $json->float('total'),
            canceled: $json->nullableBool('canceled') ?? false,
            discount: $json->nullableFloat('discount'),
            addition: $json->nullableFloat('addition'),
            additionalInfo: $json->nullableString('additionalInfo'),
        );
    }

    public function jsonSerialize(): stdClass
    {
        return JsonFields::present([
            'id' => $this->id,
            'code' => $this->code,
            'description' => $this->description,
            'quantity' => $this->quantity,
            'unitPrice' => $this->unitPrice,
            'total' => $this->total,
            'canceled' => $this->canceled ?: null,
            'discount' => $this->discount,
            'addition' => $this->addition,
            'additionalInfo' => $this->additionalInfo,
        ]);
    }
}
