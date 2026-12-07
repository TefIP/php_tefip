<?php

declare(strict_types=1);

namespace TefIP\Tests\Resource;

use Closure;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use TefIP\Enum\SalePaymentType;
use TefIP\Exception\ValidationException;
use TefIP\Model\Sale\SaleAdjustment;
use TefIP\Model\Sale\SaleItem;
use TefIP\Model\Sale\SalePayment;
use TefIP\TefIP;
use TefIP\Testing\Fake\FakeTransport;
use TefIP\Testing\Fixture\DeviceFixtures;
use TefIP\Testing\Fixture\SaleFixtures;
use TefIP\Testing\Subject;
use TefIP\Transport\HttpMethod;

final class SaleResourceTest extends TestCase
{
    /**
     * @return iterable<string, array{HttpMethod, string, ?string, mixed, Closure(TefIP): mixed}>
     */
    public static function routes(): iterable
    {
        $coupon = SaleFixtures::COUPON;
        yield 'get sale' => [HttpMethod::Get, '/sale', null, $coupon, static fn(TefIP $t): mixed => $t->sale->get()];
        yield 'start sale' => [HttpMethod::Post, '/sale', '{"customerName":"Maria"}', $coupon, static fn(TefIP $t): mixed => $t->sale->post(SaleFixtures::start())];
        yield 'update sale' => [HttpMethod::Patch, '/sale', '{"total":150.9}', $coupon, static fn(TefIP $t): mixed => $t->sale->patch(SaleFixtures::update())];
        yield 'clear sale' => [HttpMethod::Delete, '/sale/clear', null, $coupon, static fn(TefIP $t): mixed => $t->sale->clear()];
        yield 'add item' => [HttpMethod::Post, '/sale/item', SaleFixtures::ITEM_JSON, SaleFixtures::ITEM, static fn(TefIP $t): mixed => $t->saleItem->post(SaleFixtures::item())];
        yield 'patch item' => [HttpMethod::Patch, '/sale/item/X', SaleFixtures::ITEM_JSON, SaleFixtures::ITEM, static fn(TefIP $t): mixed => $t->saleItem->patch('X', SaleFixtures::item())];
        yield 'delete item' => [HttpMethod::Delete, '/sale/item/X', null, $coupon, static fn(TefIP $t): mixed => $t->saleItem->delete('X')];
        yield 'cancel item' => [HttpMethod::Post, '/sale/item/X/cancel', null, $coupon, static fn(TefIP $t): mixed => $t->saleItem->cancel('X')];
        yield 'clear items' => [HttpMethod::Delete, '/sale/item/clear', null, $coupon, static fn(TefIP $t): mixed => $t->saleItem->clear()];
        yield 'add payment' => [HttpMethod::Post, '/sale/payment', SaleFixtures::PAYMENT_JSON, SaleFixtures::PAYMENT, static fn(TefIP $t): mixed => $t->salePayment->post(SaleFixtures::payment())];
        yield 'patch payment' => [HttpMethod::Patch, '/sale/payment/X', SaleFixtures::PAYMENT_JSON, SaleFixtures::PAYMENT, static fn(TefIP $t): mixed => $t->salePayment->patch('X', SaleFixtures::payment())];
        yield 'delete payment' => [HttpMethod::Delete, '/sale/payment/X', null, $coupon, static fn(TefIP $t): mixed => $t->salePayment->delete('X')];
        yield 'clear payments' => [HttpMethod::Delete, '/sale/payment/clear', null, $coupon, static fn(TefIP $t): mixed => $t->salePayment->clear()];
        yield 'add discount' => [HttpMethod::Post, '/sale/discount', SaleFixtures::ADJUSTMENT_JSON, SaleFixtures::ADJUSTMENT, static fn(TefIP $t): mixed => $t->saleDiscount->post(SaleFixtures::adjustment())];
        yield 'patch discount' => [HttpMethod::Patch, '/sale/discount/X', SaleFixtures::ADJUSTMENT_JSON, SaleFixtures::ADJUSTMENT, static fn(TefIP $t): mixed => $t->saleDiscount->patch('X', SaleFixtures::adjustment())];
        yield 'delete discount' => [HttpMethod::Delete, '/sale/discount/X', null, $coupon, static fn(TefIP $t): mixed => $t->saleDiscount->delete('X')];
        yield 'clear discounts' => [HttpMethod::Delete, '/sale/discount/clear', null, $coupon, static fn(TefIP $t): mixed => $t->saleDiscount->clear()];
        yield 'add addition' => [HttpMethod::Post, '/sale/addition', SaleFixtures::ADJUSTMENT_JSON, SaleFixtures::ADJUSTMENT, static fn(TefIP $t): mixed => $t->saleAddition->post(SaleFixtures::adjustment())];
        yield 'patch addition' => [HttpMethod::Patch, '/sale/addition/X', SaleFixtures::ADJUSTMENT_JSON, SaleFixtures::ADJUSTMENT, static fn(TefIP $t): mixed => $t->saleAddition->patch('X', SaleFixtures::adjustment())];
        yield 'delete addition' => [HttpMethod::Delete, '/sale/addition/X', null, $coupon, static fn(TefIP $t): mixed => $t->saleAddition->delete('X')];
        yield 'clear additions' => [HttpMethod::Delete, '/sale/addition/clear', null, $coupon, static fn(TefIP $t): mixed => $t->saleAddition->clear()];
        yield 'finalize without options' => [HttpMethod::Post, '/sale/finalize', null, DeviceFixtures::SUCCESS, static fn(TefIP $t): mixed => $t->saleFinalize->post()];
        yield 'cancel with options' => [HttpMethod::Post, '/sale/cancel', '{"message":"Obrigado","showResultScreen":false}', DeviceFixtures::SUCCESS, static fn(TefIP $t): mixed => $t->saleCancel->post(SaleFixtures::closing())];
    }

    /**
     * @return iterable<string, array{Closure(TefIP): mixed}>
     */
    public static function unsafeIds(): iterable
    {
        yield 'delete item clear' => [static fn(TefIP $t): mixed => $t->saleItem->delete('clear')];
        yield 'delete payment clear' => [static fn(TefIP $t): mixed => $t->salePayment->delete('clear')];
        yield 'delete discount clear' => [static fn(TefIP $t): mixed => $t->saleDiscount->delete('clear')];
        yield 'delete addition clear' => [static fn(TefIP $t): mixed => $t->saleAddition->delete('clear')];
        yield 'patch item clear' => [static fn(TefIP $t): mixed => $t->saleItem->patch('clear', SaleFixtures::item())];
        yield 'cancel item clear' => [static fn(TefIP $t): mixed => $t->saleItem->cancel('clear')];
        yield 'delete empty id' => [static fn(TefIP $t): mixed => $t->saleItem->delete('')];
        yield 'cancel id with space' => [static fn(TefIP $t): mixed => $t->saleItem->cancel('a b')];
        yield 'patch id with slash' => [static fn(TefIP $t): mixed => $t->saleItem->patch('a/b', SaleFixtures::item())];
    }

    /**
     * @param Closure(TefIP): mixed $call
     */
    #[Test]
    #[DataProvider('routes')]
    public function sendsTheRouteWithItsBody(HttpMethod $method, string $path, ?string $body, mixed $reply, Closure $call): void
    {
        $transport = (new FakeTransport())->replyJson($reply);

        $call(Subject::tefip($transport));

        self::assertSame($method, $transport->last()->method);
        self::assertSame(Subject::BASE_URL . $path, $transport->last()->url);
        self::assertSame($body, $transport->last()->body);
    }

    /**
     * @param Closure(TefIP): mixed $call
     */
    #[Test]
    #[DataProvider('unsafeIds')]
    public function refusesAnIdThatWouldReachTheWrongRoute(Closure $call): void
    {
        $transport = new FakeTransport();

        try {
            $call(Subject::tefip($transport));
            self::fail('The id was accepted');
        } catch (ValidationException) {
            self::assertSame([], $transport->requests);
        }
    }

    #[Test]
    public function decodesTheCoupon(): void
    {
        $transport = (new FakeTransport())->replyJson(SaleFixtures::COUPON);

        $coupon = Subject::tefip($transport)->sale->get();

        self::assertSame('Maria', $coupon->sale->customerName);
        self::assertNull($coupon->sale->total);
        self::assertSame(2.0, $coupon->items[0]->quantity);
        self::assertFalse($coupon->items[0]->canceled);
        self::assertSame(SalePaymentType::Pix, $coupon->payments[0]->tPag);
        self::assertSame(1.0, $coupon->discounts[0]->value);
        self::assertSame('Taxa', $coupon->additions[0]->description);
        self::assertSame(16.0, $coupon->summary->total);
        self::assertSame(2.0, $coupon->summary->surcharge);
    }

    #[Test]
    public function returnsTheEntryTheTerminalStored(): void
    {
        $transport = (new FakeTransport())->replyJson(SaleFixtures::ITEM)->replyJson(SaleFixtures::PAYMENT)->replyJson(SaleFixtures::ADJUSTMENT);
        $tefip = Subject::tefip($transport);

        $item = $tefip->saleItem->post(SaleFixtures::item());
        $payment = $tefip->salePayment->post(SaleFixtures::payment());
        $discount = $tefip->saleDiscount->post(SaleFixtures::adjustment());

        self::assertInstanceOf(SaleItem::class, $item);
        self::assertSame(15.0, $item->total);
        self::assertInstanceOf(SalePayment::class, $payment);
        self::assertSame(16.0, $payment->value);
        self::assertInstanceOf(SaleAdjustment::class, $discount);
        self::assertSame('X', $discount->id);
    }

    #[Test]
    public function sendsEveryFieldOfAnItem(): void
    {
        $transport = (new FakeTransport())->replyJson(SaleFixtures::ITEM);
        $item = new SaleItem(id: 'X', code: '1', description: 'Café', quantity: 0.5, unitPrice: 10, total: 5.5, canceled: true, discount: 0.5, addition: 1, additionalInfo: 'Sem açúcar');

        Subject::tefip($transport)->saleItem->post($item);

        self::assertSame(
            '{"id":"X","code":"1","description":"Café","quantity":0.5,"unitPrice":10.0,"total":5.5,"canceled":true,"discount":0.5,"addition":1.0,"additionalInfo":"Sem açúcar"}',
            $transport->last()->body,
        );
    }
}
