<?php

declare(strict_types=1);

namespace TefIP\Resource;

use TefIP\Internal\Requester;
use TefIP\Internal\SaleEntries;
use TefIP\Model\Sale\SaleCoupon;
use TefIP\Model\Sale\SaleItem;

final readonly class SaleItemResource
{
    private SaleEntries $entries;

    public function __construct(Requester $requester)
    {
        $this->entries = new SaleEntries($requester, '/sale/item');
    }

    public function post(SaleItem $item, ?float $timeout = null): SaleItem
    {
        return $this->entries->post($item->id, $item, $timeout, SaleItem::fromJson(...));
    }

    public function patch(string $id, SaleItem $item, ?float $timeout = null): SaleItem
    {
        return $this->entries->patch($id, $item, $timeout, SaleItem::fromJson(...));
    }

    public function delete(string $id, ?float $timeout = null): SaleCoupon
    {
        return $this->entries->delete($id, $timeout);
    }

    public function cancel(string $id, ?float $timeout = null): SaleCoupon
    {
        return $this->entries->cancel($id, $timeout);
    }

    public function clear(?float $timeout = null): SaleCoupon
    {
        return $this->entries->clear($timeout);
    }
}
