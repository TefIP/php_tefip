<?php

declare(strict_types=1);

require __DIR__ . '/../vendor/autoload.php';

use TefIP\Enum\SalePaymentType;
use TefIP\Enum\TransactionType;
use TefIP\Exception\RequestException;
use TefIP\Exception\TefIPException;
use TefIP\Exception\UnexpectedResponseException;
use TefIP\Model\Sale\SaleData;
use TefIP\Model\Sale\SaleItem;
use TefIP\Model\Sale\SalePayment;
use TefIP\Model\Transaction\TransactionRequest;
use TefIP\TefIP;

$tefip = new TefIP(
    baseUrl: 'http://127.0.0.1:9050',
    username: 'pdv',
    password: 'senha-do-pdv',
    timeout: 10,
);

$referenceId = 'PEDIDO-1001';

$tefip->sale->post(new SaleData(customerName: 'Maria'));
$tefip->saleItem->post(new SaleItem(id: 'ITEM-1', code: '7891000100103', description: 'Café', quantity: 2, unitPrice: 7.5, total: 15));

try {
    $charge = $tefip->transaction->post(
        new TransactionRequest(tPag: TransactionType::Pix, amount: 15, referenceId: $referenceId),
        callerName: 'Caixa 1',
        timeout: 180,
    );
} catch (RequestException|UnexpectedResponseException $exception) {
    if ($exception->outcomeUnknown) {
        echo "The charge may have gone through. Do not charge again: check transaction {$referenceId} first.\n";
        exit(1);
    }
    echo "The terminal refused the charge: {$exception->getMessage()}\n";
    $tefip->saleCancel->post();
    exit(1);
} catch (TefIPException $exception) {
    echo "Invalid request: {$exception->getMessage()}\n";
    exit(1);
}

$tefip->salePayment->post(new SalePayment(id: 'PAG-1', value: 15, tPag: SalePaymentType::Pix));
$tefip->saleFinalize->post();

echo "Paid. NSU: {$charge->nsu}\n";
