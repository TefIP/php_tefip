<?php

declare(strict_types=1);

namespace TefIP\Testing\Contract;

use Closure;
use TefIP\Enum\CardPaymentType;
use TefIP\Enum\InstallmentType;
use TefIP\Enum\LogLevel;
use TefIP\Enum\LogSource;
use TefIP\Model\Card\CardRequest;
use TefIP\Model\Log\LogFilter;
use TefIP\Model\Sale\SaleData;
use TefIP\TefIP;
use TefIP\Testing\Fixture\CardFixtures;
use TefIP\Testing\Fixture\DeviceFixtures;
use TefIP\Testing\Fixture\LogFixtures;
use TefIP\Testing\Fixture\SaleFixtures;
use TefIP\Testing\Fixture\ScreenFixtures;
use TefIP\Testing\Fixture\TransactionFixtures;

final class ContractCalls
{
    public const RAW = 'raw';

    public const CARD_ORDER_WITH_TEXT_AMOUNT = '{"referenceId":"r","type":"payment","payload":{"amount":"10.50"}}';

    public const COUPON_WITHOUT_SUMMARY = '{"sale":{},"items":[],"payments":[],"discounts":[],"additions":[]}';

    private function __construct() {}

    /**
     * @return array<string, array{Closure(TefIP): mixed, mixed, int}>
     */
    public static function all(): array
    {
        $coupon = SaleFixtures::COUPON;
        $success = DeviceFixtures::SUCCESS;
        $filter = new LogFilter(LogLevel::Error, LogSource::Http, new \DateTimeImmutable('@1704067200'), new \DateTimeImmutable('@1704153600'), 10);

        return [
            'status' => [static fn(TefIP $t): mixed => $t->status->get(), DeviceFixtures::STATUS, 200],
            'info' => [static fn(TefIP $t): mixed => $t->info->get(), DeviceFixtures::INFO, 200],
            'restart' => [static fn(TefIP $t): mixed => $t->restart->post(), DeviceFixtures::STATUS, 200],
            'transaction charge' => [static fn(TefIP $t): mixed => $t->transaction->post(TransactionFixtures::request(), callerName: TransactionFixtures::CALLER_NAME), TransactionFixtures::RESPONSE, 200],
            'transaction list' => [static fn(TefIP $t): mixed => $t->transaction->getAll(), [TransactionFixtures::ROW], 200],
            'transaction get' => [static fn(TefIP $t): mixed => $t->transaction->get(TransactionFixtures::REFERENCE_ID), TransactionFixtures::ROW, 200],
            'transaction reversal' => [static fn(TefIP $t): mixed => $t->reversal->post(TransactionFixtures::REFERENCE_ID, callerName: TransactionFixtures::CALLER_NAME), TransactionFixtures::RESPONSE, 200],
            'card post' => [static fn(TefIP $t): mixed => $t->card->post(CardFixtures::payment()), CardFixtures::RESPONSE, 201],
            'card get' => [static fn(TefIP $t): mixed => $t->card->get(CardFixtures::REFERENCE_ID), CardFixtures::ANSWERED_RESPONSE, 200],
            'card delete' => [static fn(TefIP $t): mixed => $t->card->delete(CardFixtures::REFERENCE_ID), CardFixtures::PENDING_RESPONSE, 200],
            'card complete' => [static fn(TefIP $t): mixed => $t->card->complete(CardFixtures::REFERENCE_ID), CardFixtures::REVERSED_RESPONSE, 200],
            'sale get' => [static fn(TefIP $t): mixed => $t->sale->get(), $coupon, 200],
            'sale post' => [static fn(TefIP $t): mixed => $t->sale->post(new SaleData('123.456.789-00', 'Maria', 'Ana', 'Mesa 12', 150.9)), $coupon, 200],
            'sale patch' => [static fn(TefIP $t): mixed => $t->sale->patch(SaleFixtures::update()), $coupon, 200],
            'sale clear' => [static fn(TefIP $t): mixed => $t->sale->clear(), $coupon, 200],
            'item post' => [static fn(TefIP $t): mixed => $t->saleItem->post(SaleFixtures::item()), SaleFixtures::ITEM, 200],
            'item patch' => [static fn(TefIP $t): mixed => $t->saleItem->patch('X', SaleFixtures::item()), SaleFixtures::ITEM, 200],
            'item delete' => [static fn(TefIP $t): mixed => $t->saleItem->delete('X'), $coupon, 200],
            'item cancel' => [static fn(TefIP $t): mixed => $t->saleItem->cancel('X'), $coupon, 200],
            'item clear' => [static fn(TefIP $t): mixed => $t->saleItem->clear(), $coupon, 200],
            'payment post' => [static fn(TefIP $t): mixed => $t->salePayment->post(SaleFixtures::payment()), SaleFixtures::PAYMENT, 200],
            'payment patch' => [static fn(TefIP $t): mixed => $t->salePayment->patch('X', SaleFixtures::payment()), SaleFixtures::PAYMENT, 200],
            'payment delete' => [static fn(TefIP $t): mixed => $t->salePayment->delete('X'), $coupon, 200],
            'payment clear' => [static fn(TefIP $t): mixed => $t->salePayment->clear(), $coupon, 200],
            'discount post' => [static fn(TefIP $t): mixed => $t->saleDiscount->post(SaleFixtures::adjustment()), SaleFixtures::ADJUSTMENT, 200],
            'discount patch' => [static fn(TefIP $t): mixed => $t->saleDiscount->patch('X', SaleFixtures::adjustment()), SaleFixtures::ADJUSTMENT, 200],
            'discount delete' => [static fn(TefIP $t): mixed => $t->saleDiscount->delete('X'), $coupon, 200],
            'discount clear' => [static fn(TefIP $t): mixed => $t->saleDiscount->clear(), $coupon, 200],
            'addition post' => [static fn(TefIP $t): mixed => $t->saleAddition->post(SaleFixtures::adjustment()), SaleFixtures::ADJUSTMENT, 200],
            'addition patch' => [static fn(TefIP $t): mixed => $t->saleAddition->patch('X', SaleFixtures::adjustment()), SaleFixtures::ADJUSTMENT, 200],
            'addition delete' => [static fn(TefIP $t): mixed => $t->saleAddition->delete('X'), $coupon, 200],
            'addition clear' => [static fn(TefIP $t): mixed => $t->saleAddition->clear(), $coupon, 200],
            'sale finalize' => [static fn(TefIP $t): mixed => $t->saleFinalize->post(SaleFixtures::closing()), $success, 200],
            'sale cancel' => [static fn(TefIP $t): mixed => $t->saleCancel->post(SaleFixtures::closing()), $success, 200],
            'ask' => [static fn(TefIP $t): mixed => $t->ask->post(ScreenFixtures::fullAskRequest()), ScreenFixtures::ANSWER_WITH_DISPLAY_VALUE, 200],
            'ask form' => [static fn(TefIP $t): mixed => $t->askForm->post(ScreenFixtures::askFormRequest()), [ScreenFixtures::ANSWER_WITHOUT_DISPLAY_VALUE], 200],
            'ask cancel' => [static fn(TefIP $t): mixed => $t->askCancel->post(), $success, 200],
            'display image bytes' => [static fn(TefIP $t): mixed => $t->displayImage->post(ScreenFixtures::IMAGE_BYTES, showCloseButton: false), $success, 200],
            'display image source' => [static fn(TefIP $t): mixed => $t->displayImage->postSource(ScreenFixtures::displayImage()), $success, 200],
            'display text' => [static fn(TefIP $t): mixed => $t->displayText->post(ScreenFixtures::displayText()), $success, 200],
            'display carousel' => [static fn(TefIP $t): mixed => $t->displayCarousel->post(ScreenFixtures::displayCarousel()), $success, 200],
            'display clear' => [static fn(TefIP $t): mixed => $t->displayClear->post(), $success, 200],
            'display pop' => [static fn(TefIP $t): mixed => $t->displayPop->post(), $success, 200],
            'print image' => [static fn(TefIP $t): mixed => $t->printImage->post(ScreenFixtures::IMAGE_BYTES), $success, 200],
            'print text' => [static fn(TefIP $t): mixed => $t->printText->post(ScreenFixtures::TEXT_CONTENT), $success, 200],
            'print xml' => [static fn(TefIP $t): mixed => $t->printXml->post(ScreenFixtures::XML), $success, 200],
            'print acbr' => [static fn(TefIP $t): mixed => $t->printAcbr->post(ScreenFixtures::ACBR), $success, 200],
            'log list' => [static fn(TefIP $t): mixed => $t->log->getAll($filter, search: 'erro', includeDetails: true), [LogFixtures::ROW, LogFixtures::SECOND_ROW], 200],
            'log zip' => [static fn(TefIP $t): mixed => $t->log->downloadZip($filter), self::RAW, 200],
            'log stream' => [static fn(TefIP $t): mixed => iterator_to_array($t->log->stream()), self::RAW, 200],
            'notification' => [static fn(TefIP $t): mixed => $t->notification->post(ScreenFixtures::notification()), $success, 200],
        ];
    }

    /**
     * @return array<string, CardRequest>
     */
    public static function cardOrders(): array
    {
        return [
            'payment with defaults' => CardFixtures::payment(),
            'payment with every field' => CardRequest::payment('P2', 99.9, CardPaymentType::Credit, 3, InstallmentType::Buyer, ['table' => 12], 'Mesa 12'),
            'reversal by card' => CardRequest::reversalByCard('R1', 'P1'),
            'reversal by transaction' => CardRequest::reversalByTransaction('R2', 'a1'),
            'print text' => CardRequest::printText('T1', ScreenFixtures::TEXT_CONTENT),
            'print image' => CardRequest::printImage('I1', base64_encode(ScreenFixtures::IMAGE_BYTES)),
            'print xml' => CardRequest::printXml('X1', ScreenFixtures::XML),
            'print acbr' => CardRequest::printAcbr('A1', ScreenFixtures::ACBR),
            'ask' => CardRequest::ask('Q1', ScreenFixtures::fullAskRequest()),
            'ask form' => CardRequest::askForm('F1', ScreenFixtures::askFormRequest()),
            'notification' => CardRequest::notification('N1', ScreenFixtures::notification()),
            'display text' => CardRequest::displayText('D1', ScreenFixtures::displayText()),
            'display image' => CardRequest::displayImage('D2', ScreenFixtures::displayImage()),
        ];
    }
}
