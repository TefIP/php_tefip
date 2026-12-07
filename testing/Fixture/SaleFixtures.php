<?php

declare(strict_types=1);

namespace TefIP\Testing\Fixture;

use TefIP\Enum\SalePaymentType;
use TefIP\Model\Sale\SaleAdjustment;
use TefIP\Model\Sale\SaleClosingOptions;
use TefIP\Model\Sale\SaleData;
use TefIP\Model\Sale\SaleItem;
use TefIP\Model\Sale\SalePayment;

final class SaleFixtures
{
    public const ITEM_JSON = '{"id":"X","code":"1","description":"Café","quantity":2.0,"unitPrice":7.5,"total":15.0}';

    public const PAYMENT_JSON = '{"id":"X","tPag":"17","value":16.0}';

    public const ADJUSTMENT_JSON = '{"id":"X","value":1.0}';

    public const COUPON = [
        'sale' => ['customerName' => 'Maria', 'total' => null],
        'items' => [['id' => 'X', 'code' => '1', 'description' => 'Café', 'canceled' => false, 'quantity' => 2, 'unitPrice' => 7.5, 'discount' => null, 'addition' => null, 'total' => 15, 'additionalInfo' => null]],
        'payments' => [['id' => 'P', 'tPag' => '17', 'description' => null, 'value' => 16, 'additionalInfo' => null]],
        'discounts' => [['id' => 'D', 'description' => null, 'value' => 1, 'additionalInfo' => null]],
        'additions' => [['id' => 'A', 'description' => 'Taxa', 'value' => 2, 'additionalInfo' => null]],
        'summary' => ['subtotal' => 15, 'surcharge' => 2, 'discount' => 1, 'itemDiscount' => 0, 'itemAddition' => 0, 'total' => 16],
    ];

    public const ITEM = ['id' => 'X', 'code' => '1', 'description' => 'Café', 'quantity' => 2, 'unitPrice' => 7.5, 'total' => 15];

    public const PAYMENT = ['id' => 'X', 'tPag' => '17', 'value' => 16];

    public const ADJUSTMENT = ['id' => 'X', 'value' => 1];

    private function __construct() {}

    public static function start(): SaleData
    {
        return new SaleData(customerName: 'Maria');
    }

    public static function update(): SaleData
    {
        return new SaleData(total: 150.9);
    }

    public static function item(): SaleItem
    {
        return new SaleItem(id: 'X', code: '1', description: 'Café', quantity: 2, unitPrice: 7.5, total: 15);
    }

    public static function payment(): SalePayment
    {
        return new SalePayment(id: 'X', value: 16, tPag: SalePaymentType::Pix);
    }

    public static function adjustment(): SaleAdjustment
    {
        return new SaleAdjustment(id: 'X', value: 1);
    }

    public static function closing(): SaleClosingOptions
    {
        return new SaleClosingOptions(message: 'Obrigado', showResultScreen: false);
    }
}
