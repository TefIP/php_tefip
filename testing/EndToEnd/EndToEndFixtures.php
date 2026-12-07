<?php

declare(strict_types=1);

namespace TefIP\Testing\EndToEnd;

use TefIP\Enum\TransactionType;
use TefIP\Model\Card\CardRequest;
use TefIP\Model\Transaction\TransactionRequest;

final class EndToEndFixtures
{
    public const CHARGE_REFERENCE_ID = 'PDV:1@~';

    public const CALLER_NAME = 'Caixa 1';

    public const REVERSAL_CALLER_NAME = 'Gerente_2';

    public const CARD_REFERENCE_ID = 'Mesa 12/A';

    public const PRINT_CARD_REFERENCE_ID = 'Senha A042';

    private function __construct() {}

    public static function charge(): TransactionRequest
    {
        return new TransactionRequest(tPag: TransactionType::Credit, amount: 300, referenceId: self::CHARGE_REFERENCE_ID);
    }

    public static function busyCharge(): TransactionRequest
    {
        return new TransactionRequest(tPag: TransactionType::Pix, amount: 10.5, referenceId: 'PDV-BUSY');
    }

    public static function paymentCard(): CardRequest
    {
        return CardRequest::payment(referenceId: self::CARD_REFERENCE_ID, amount: 150.9, description: 'Mesa 12');
    }

    public static function printCard(): CardRequest
    {
        return CardRequest::printText(self::PRINT_CARD_REFERENCE_ID, [['line' => ['content' => 'Senha A042']]]);
    }
}
