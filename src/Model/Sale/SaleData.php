<?php

declare(strict_types=1);

namespace TefIP\Model\Sale;

use JsonSerializable;
use stdClass;
use TefIP\Internal\JsonFields;
use TefIP\Internal\JsonObject;

final readonly class SaleData implements JsonSerializable
{
    public function __construct(
        public ?string $customerDocument = null,
        public ?string $customerName = null,
        public ?string $sellerName = null,
        public ?string $additionalInfo = null,
        public ?float $total = null,
    ) {}

    public static function fromJson(JsonObject $json): self
    {
        return new self(
            customerDocument: $json->nullableString('customerDocument'),
            customerName: $json->nullableString('customerName'),
            sellerName: $json->nullableString('sellerName'),
            additionalInfo: $json->nullableString('additionalInfo'),
            total: $json->nullableFloat('total'),
        );
    }

    public function jsonSerialize(): stdClass
    {
        return JsonFields::present([
            'customerDocument' => $this->customerDocument,
            'customerName' => $this->customerName,
            'sellerName' => $this->sellerName,
            'additionalInfo' => $this->additionalInfo,
            'total' => $this->total,
        ]);
    }
}
