<?php

declare(strict_types=1);

namespace TefIP\Model\Sale;

use TefIP\Internal\JsonObject;

final readonly class SaleSummary
{
    public function __construct(
        public float $subtotal,
        public float $discount,
        public float $itemDiscount,
        public float $itemAddition,
        public float $surcharge,
        public float $total,
    ) {}

    public static function fromJson(JsonObject $json): self
    {
        return new self(
            subtotal: $json->float('subtotal'),
            discount: $json->float('discount'),
            itemDiscount: $json->float('itemDiscount'),
            itemAddition: $json->float('itemAddition'),
            surcharge: $json->float('surcharge'),
            total: $json->float('total'),
        );
    }
}
