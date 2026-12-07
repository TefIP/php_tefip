<?php

declare(strict_types=1);

namespace TefIP\Model\Sale;

use TefIP\Internal\JsonObject;

final readonly class SaleCoupon
{
    /**
     * @param list<SaleItem> $items
     * @param list<SalePayment> $payments
     * @param list<SaleAdjustment> $discounts
     * @param list<SaleAdjustment> $additions
     */
    public function __construct(
        public SaleData $sale,
        public array $items,
        public array $payments,
        public array $discounts,
        public array $additions,
        public SaleSummary $summary,
    ) {}

    public static function fromJson(JsonObject $json): self
    {
        return new self(
            sale: SaleData::fromJson($json->object('sale')),
            items: array_map(SaleItem::fromJson(...), $json->objects('items')),
            payments: array_map(SalePayment::fromJson(...), $json->objects('payments')),
            discounts: array_map(SaleAdjustment::fromJson(...), $json->objects('discounts')),
            additions: array_map(SaleAdjustment::fromJson(...), $json->objects('additions')),
            summary: SaleSummary::fromJson($json->object('summary')),
        );
    }
}
