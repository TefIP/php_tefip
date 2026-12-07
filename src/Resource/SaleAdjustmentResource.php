<?php

declare(strict_types=1);

namespace TefIP\Resource;

use TefIP\Internal\Requester;
use TefIP\Internal\SaleEntries;
use TefIP\Model\Sale\SaleAdjustment;
use TefIP\Model\Sale\SaleCoupon;

final readonly class SaleAdjustmentResource
{
    private SaleEntries $entries;

    public function __construct(Requester $requester, string $path)
    {
        $this->entries = new SaleEntries($requester, $path);
    }

    public function post(SaleAdjustment $adjustment, ?float $timeout = null): SaleAdjustment
    {
        return $this->entries->post($adjustment->id, $adjustment, $timeout, SaleAdjustment::fromJson(...));
    }

    public function patch(string $id, SaleAdjustment $adjustment, ?float $timeout = null): SaleAdjustment
    {
        return $this->entries->patch($id, $adjustment, $timeout, SaleAdjustment::fromJson(...));
    }

    public function delete(string $id, ?float $timeout = null): SaleCoupon
    {
        return $this->entries->delete($id, $timeout);
    }

    public function clear(?float $timeout = null): SaleCoupon
    {
        return $this->entries->clear($timeout);
    }
}
