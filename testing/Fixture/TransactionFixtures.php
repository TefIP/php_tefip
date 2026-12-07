<?php

declare(strict_types=1);

namespace TefIP\Testing\Fixture;

use TefIP\Enum\TransactionType;
use TefIP\Model\Transaction\TransactionRequest;

final class TransactionFixtures
{
    public const REFERENCE_ID = 'PDV-1';

    public const CALLER_NAME = 'Caixa 1';

    public const RESPONSE = [
        'nsu' => '123456',
        'cnpj' => '12345678000199',
        'txid' => 'abc',
        'cAut' => null,
        'tBand' => null,
        'tPag' => '17',
        'acquirer' => 'stone',
        'details' => null,
    ];

    public const ROW = [
        'referenceId' => 'PDV-1',
        'type' => 'pix',
        'transactionStatus' => 'paid',
        'installmentType' => 'single',
        'amount' => 10.5,
        'installments' => 1,
        'createdAt' => 1704067200,
        'updatedAt' => 1704067200,
        'cancelledAt' => null,
        'nsu' => '123456',
        'cnpj' => '12345678000199',
        'cAut' => null,
        'tBand' => null,
        'tPag' => '17',
        'txid' => 'abc',
        'acquirer' => 'stone',
        'chargeOrigin' => 'api',
        'chargeIdentification' => 'Caixa 1',
        'reversalOrigin' => null,
        'reversalIdentification' => null,
        'paymentDetails' => ['a' => 1],
        'reversalDetails' => null,
    ];

    public const ROW_WITH_TEXT_DETAILS = ['paymentDetails' => '{"a":1}'] + self::ROW;

    public const ROW_WITH_UNKNOWN_STATUS = ['transactionStatus' => 'refunded'] + self::ROW;

    private function __construct() {}

    public static function request(): TransactionRequest
    {
        return new TransactionRequest(tPag: TransactionType::Pix, amount: 10.5, referenceId: self::REFERENCE_ID);
    }
}
