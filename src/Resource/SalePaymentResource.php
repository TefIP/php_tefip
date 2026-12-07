<?php

declare(strict_types=1);

namespace TefIP\Resource;

use TefIP\Internal\Requester;
use TefIP\Internal\SaleEntries;
use TefIP\Model\Sale\SaleCoupon;
use TefIP\Model\Sale\SalePayment;

final readonly class SalePaymentResource
{
    private SaleEntries $entries;

    public function __construct(Requester $requester)
    {
        $this->entries = new SaleEntries($requester, '/sale/payment');
    }

    public function post(SalePayment $payment, ?float $timeout = null): SalePayment
    {
        return $this->entries->post($payment->id, $payment, $timeout, SalePayment::fromJson(...));
    }

    public function patch(string $id, SalePayment $payment, ?float $timeout = null): SalePayment
    {
        return $this->entries->patch($id, $payment, $timeout, SalePayment::fromJson(...));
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
