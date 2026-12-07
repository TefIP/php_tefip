<?php

declare(strict_types=1);

namespace TefIP\Tests\Model;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use TefIP\Enum\CardPaymentType;
use TefIP\Enum\InstallmentType;
use TefIP\Exception\ValidationException;
use TefIP\Internal\JsonCodec;
use TefIP\Model\Card\CardRequest;
use TefIP\Testing\Fixture\CardFixtures;
use TefIP\Testing\Fixture\ScreenFixtures;

final class CardRequestTest extends TestCase
{
    /**
     * @return iterable<string, array{CardRequest, string}>
     */
    public static function orders(): iterable
    {
        yield 'reversal by card' => [
            CardRequest::reversalByCard('r', 'x'),
            '{"referenceId":"r","type":"reversal","payload":{"cardReferenceId":"x"}}',
        ];
        yield 'reversal by transaction' => [
            CardRequest::reversalByTransaction('r', 'y'),
            '{"referenceId":"r","type":"reversal","payload":{"transactionReferenceId":"y"}}',
        ];
        yield 'print text' => [
            CardRequest::printText('r', [['line' => ['content' => 'a']]]),
            '{"referenceId":"r","type":"print_text","payload":{"content":[{"line":{"content":"a"}}]}}',
        ];
        yield 'print image' => [
            CardRequest::printImage('r', 'aGk='),
            '{"referenceId":"r","type":"print_image","payload":{"image":"aGk="}}',
        ];
        yield 'print xml' => [
            CardRequest::printXml('r', '<a/>'),
            '{"referenceId":"r","type":"print_xml","payload":{"xml":"<a/>"}}',
        ];
        yield 'print acbr' => [
            CardRequest::printAcbr('r', 'c'),
            '{"referenceId":"r","type":"print_acbr","payload":{"content":"c"}}',
        ];
        yield 'ask' => [
            CardRequest::ask('r', ScreenFixtures::askRequest()),
            '{"referenceId":"r","type":"ask","payload":{"parameters":{},"question":{"type":"CPF"}}}',
        ];
        yield 'ask form' => [
            CardRequest::askForm('r', ScreenFixtures::askFormRequest()),
            '{"referenceId":"r","type":"ask_form","payload":{"parameters":{},"questions":[{"id":1,"type":"TEXT"}]}}',
        ];
        yield 'notification' => [
            CardRequest::notification('r', ScreenFixtures::notification()),
            '{"referenceId":"r","type":"notification","payload":{"title":"Pedido","message":"Novo pedido"}}',
        ];
        yield 'display text' => [
            CardRequest::displayText('r', ScreenFixtures::displayText()),
            '{"referenceId":"r","type":"display_text","payload":{"content":[{"line":{"content":"TEF IP","customization":{"font_size":18,"alignment":1}}}],"backgroundColor":"white"}}',
        ];
        yield 'display image' => [
            CardRequest::displayImage('r', ScreenFixtures::displayImage()),
            '{"referenceId":"r","type":"display_image","payload":{"image":"https://example.com/a.png","showCloseButton":false}}',
        ];
    }

    #[Test]
    public function buildsAPaymentOrderWithDefaultsAndNoTPag(): void
    {
        self::assertSame(
            '{"referenceId":"P1","type":"payment","payload":{"amount":150.0,"installments":1,"installmentType":"single"}}',
            JsonCodec::encode(CardFixtures::payment()),
        );
    }

    #[Test]
    public function buildsAPaymentOrderWithEveryField(): void
    {
        $order = CardRequest::payment(
            referenceId: 'P1',
            amount: 0.1 + 0.2,
            tPag: CardPaymentType::Credit,
            installments: 3,
            installmentType: InstallmentType::Buyer,
            details: ['table' => 12],
            description: 'Mesa 12',
        );

        self::assertSame(
            '{"referenceId":"P1","type":"payment","description":"Mesa 12","payload":{"amount":0.3,"tPag":"03","installments":3,"installmentType":"buyer","details":{"table":12}}}',
            JsonCodec::encode($order),
        );
    }

    #[Test]
    public function refusesInstallmentsWithoutTPag(): void
    {
        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('tPag is required when installmentType is seller');

        CardRequest::payment(referenceId: 'P1', amount: 1, installmentType: InstallmentType::Seller);
    }

    #[Test]
    public function refusesAnAmountWithMoreThanTwoDecimals(): void
    {
        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('payload.amount must be a positive BRL amount with at most 2 decimals');

        CardRequest::payment(referenceId: 'P1', amount: 1.005);
    }

    #[Test]
    public function refusesAnEmptyReferenceId(): void
    {
        $this->expectException(ValidationException::class);

        CardRequest::printXml('', '<a/>');
    }

    #[Test]
    public function keepsTheContentGivenWhenTheCallerChangesItsArrayLater(): void
    {
        $content = [['text' => 'a']];
        $order = CardRequest::printText('r', $content);
        $content[] = ['text' => 'b'];

        self::assertSame('{"referenceId":"r","type":"print_text","payload":{"content":[{"text":"a"}]}}', JsonCodec::encode($order));
    }

    #[Test]
    #[DataProvider('orders')]
    public function buildsEachKindOfOrder(CardRequest $order, string $expected): void
    {
        self::assertSame($expected, JsonCodec::encode($order));
    }
}
