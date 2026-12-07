<?php

declare(strict_types=1);

namespace TefIP\Tests\Resource;

use DateTimeImmutable;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use TefIP\Enum\InstallmentType;
use TefIP\Enum\PaymentMethod;
use TefIP\Enum\TransactionOrigin;
use TefIP\Enum\TransactionStatus;
use TefIP\Enum\TransactionType;
use TefIP\Exception\UnexpectedResponseException;
use TefIP\Exception\ValidationException;
use TefIP\Model\Transaction\TransactionRequest;
use TefIP\Testing\Fake\FakeTransport;
use TefIP\Testing\Fixture\TransactionFixtures;
use TefIP\Testing\Subject;
use TefIP\Transport\HttpMethod;

final class TransactionResourceTest extends TestCase
{
    /**
     * @return iterable<string, array{string}>
     */
    public static function unaddressableReferenceIds(): iterable
    {
        yield 'space' => ['PDV 1'];
        yield 'slash' => ['a/b'];
        yield 'empty' => [''];
        yield 'percent' => ['a%b'];
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function refusedCallerNames(): iterable
    {
        yield 'empty' => [''];
        yield '65 characters' => [str_repeat('a', 65)];
        yield 'line break' => ["Caixa\n1"];
        yield 'accent' => ['Balcão'];
    }

    #[Test]
    public function postsTheChargeWithDefaultsAndTheCallerNameHeader(): void
    {
        $transport = (new FakeTransport())->replyJson(TransactionFixtures::RESPONSE);

        $response = Subject::tefip($transport)->transaction->post(TransactionFixtures::request(), callerName: TransactionFixtures::CALLER_NAME);

        self::assertSame('123456', $response->nsu);
        self::assertSame('abc', $response->txid);
        self::assertNull($response->cAut);
        self::assertSame(HttpMethod::Post, $transport->last()->method);
        self::assertSame(Subject::BASE_URL . '/transaction', $transport->last()->url);
        self::assertSame(TransactionFixtures::CALLER_NAME, $transport->last()->headers['X-Caller-Name']);
        self::assertSame('application/json', $transport->last()->headers['Content-Type']);
        self::assertSame(
            ['tPag' => '17', 'amount' => 10.5, 'installments' => 1, 'installmentType' => 'single', 'referenceId' => 'PDV-1'],
            $transport->lastJson(),
        );
    }

    #[Test]
    public function sendsInstallmentsAndDetails(): void
    {
        $transport = (new FakeTransport())->replyJson(TransactionFixtures::RESPONSE);
        $request = new TransactionRequest(
            tPag: TransactionType::Credit,
            amount: 300,
            referenceId: 'ORDER-2',
            installments: 3,
            installmentType: InstallmentType::Seller,
            details: ['note' => 'x'],
        );

        Subject::tefip($transport)->transaction->post($request);

        self::assertSame('{"tPag":"03","amount":300.0,"installments":3,"installmentType":"seller","referenceId":"ORDER-2","details":{"note":"x"}}', $transport->last()->body);
    }

    #[Test]
    public function sendsNoCallerNameHeaderWhenItIsNotGiven(): void
    {
        $transport = (new FakeTransport())->replyJson(TransactionFixtures::RESPONSE);

        Subject::tefip($transport)->transaction->post(TransactionFixtures::request());

        self::assertArrayNotHasKey('X-Caller-Name', $transport->last()->headers);
    }

    #[Test]
    public function acceptsAChargeWithoutReferenceId(): void
    {
        $transport = (new FakeTransport())->replyJson(TransactionFixtures::RESPONSE);

        Subject::tefip($transport)->transaction->post(new TransactionRequest(tPag: TransactionType::Pix, amount: 1));

        self::assertSame(['tPag' => '17', 'amount' => 1.0, 'installments' => 1, 'installmentType' => 'single'], $transport->lastJson());
    }

    #[Test]
    public function refusesAnAmountWithMoreThanTwoDecimalsBeforeSending(): void
    {
        $this->expectException(ValidationException::class);

        new TransactionRequest(tPag: TransactionType::Pix, amount: 10.005);
    }

    #[Test]
    #[DataProvider('unaddressableReferenceIds')]
    public function refusesAReferenceIdThatTheTransactionRoutesCouldNotAddress(string $referenceId): void
    {
        $this->expectException(ValidationException::class);

        new TransactionRequest(tPag: TransactionType::Pix, amount: 1, referenceId: $referenceId);
    }

    #[Test]
    public function refusesLessThanOneInstallment(): void
    {
        $this->expectException(ValidationException::class);

        new TransactionRequest(tPag: TransactionType::Credit, amount: 1, installments: 0);
    }

    #[Test]
    #[DataProvider('refusedCallerNames')]
    public function refusesTheCallerNameWithoutSending(string $callerName): void
    {
        $transport = new FakeTransport();

        try {
            Subject::tefip($transport)->transaction->post(TransactionFixtures::request(), callerName: $callerName);
            self::fail('The caller name was accepted');
        } catch (ValidationException) {
            self::assertSame([], $transport->requests);
        }
    }

    #[Test]
    public function listsTransactionsWithUnixDatesEnumsAndDecodedDetails(): void
    {
        $transport = (new FakeTransport())->replyJson([TransactionFixtures::ROW]);

        [$first] = Subject::tefip($transport)->transaction->getAll();

        self::assertEquals(new DateTimeImmutable('@1704067200'), $first->createdAt);
        self::assertNull($first->cancelledAt);
        self::assertSame(PaymentMethod::Pix, $first->type);
        self::assertSame(TransactionStatus::Paid, $first->transactionStatus);
        self::assertSame(InstallmentType::Single, $first->installmentType);
        self::assertSame(TransactionOrigin::Api, $first->chargeOrigin);
        self::assertNull($first->reversalOrigin);
        self::assertSame('Caixa 1', $first->chargeIdentification);
        self::assertSame(10.5, $first->amount);
        self::assertSame(['a' => 1], $first->paymentDetails);
        self::assertNull($first->reversalDetails);
        self::assertSame(Subject::BASE_URL . '/transaction', $transport->last()->url);
        self::assertSame(HttpMethod::Get, $transport->last()->method);
    }

    #[Test]
    public function decodesDetailsSentAsAJsonString(): void
    {
        $transport = (new FakeTransport())->replyJson(TransactionFixtures::ROW_WITH_TEXT_DETAILS);

        self::assertSame(['a' => 1], Subject::tefip($transport)->transaction->get('PDV-1')->paymentDetails);
    }

    #[Test]
    public function getsOneTransactionByReferenceId(): void
    {
        $transport = (new FakeTransport())->replyJson(TransactionFixtures::ROW);

        Subject::tefip($transport)->transaction->get('PDV-1');

        self::assertSame(Subject::BASE_URL . '/transaction/PDV-1', $transport->last()->url);
    }

    #[Test]
    public function throwsUnexpectedResponseExceptionForAStatusTheSdkDoesNotKnow(): void
    {
        $transport = (new FakeTransport())->replyJson(TransactionFixtures::ROW_WITH_UNKNOWN_STATUS);

        try {
            Subject::tefip($transport)->transaction->get('PDV-1');
            self::fail('The unknown status was accepted');
        } catch (UnexpectedResponseException $exception) {
            self::assertFalse($exception->outcomeUnknown);
        }
    }

    #[Test]
    #[DataProvider('unaddressableReferenceIds')]
    public function refusesAnUnaddressableReferenceIdOnQueryAndReversal(string $referenceId): void
    {
        $transport = new FakeTransport();
        $tefip = Subject::tefip($transport);

        $refused = 0;
        foreach ([static fn() => $tefip->transaction->get($referenceId), static fn() => $tefip->reversal->post($referenceId)] as $call) {
            try {
                $call();
            } catch (ValidationException) {
                $refused++;
            }
        }

        self::assertSame(2, $refused);
        self::assertSame([], $transport->requests);
    }

    #[Test]
    public function postsTheReversalToItsPathWithTheCallerName(): void
    {
        $transport = (new FakeTransport())->replyJson(TransactionFixtures::RESPONSE);

        Subject::tefip($transport)->reversal->post('PDV-1', callerName: TransactionFixtures::CALLER_NAME);

        self::assertSame(HttpMethod::Post, $transport->last()->method);
        self::assertSame(Subject::BASE_URL . '/transaction/PDV-1/reversal', $transport->last()->url);
        self::assertSame(TransactionFixtures::CALLER_NAME, $transport->last()->headers['X-Caller-Name']);
        self::assertNull($transport->last()->body);
    }
}
