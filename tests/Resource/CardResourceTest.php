<?php

declare(strict_types=1);

namespace TefIP\Tests\Resource;

use DateTimeImmutable;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use TefIP\Enum\CardAttemptOutcome;
use TefIP\Enum\CardStatus;
use TefIP\Enum\CardType;
use TefIP\Enum\InstallmentType;
use TefIP\Exception\ValidationException;
use TefIP\Testing\Fake\FakeTransport;
use TefIP\Testing\Fixture\CardFixtures;
use TefIP\Testing\Subject;
use TefIP\Transport\HttpMethod;

final class CardResourceTest extends TestCase
{
    /**
     * @return iterable<string, array{string, HttpMethod, string}>
     */
    public static function actionsByReferenceId(): iterable
    {
        yield 'get' => ['get', HttpMethod::Get, ''];
        yield 'delete' => ['delete', HttpMethod::Delete, ''];
        yield 'complete' => ['complete', HttpMethod::Post, '/complete'];
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function refusedReferenceIds(): iterable
    {
        yield 'empty' => [''];
        yield 'dot' => ['.'];
        yield 'dot dot' => ['..'];
    }

    #[Test]
    public function postsTheOrderAndDecodesTheCard(): void
    {
        $transport = (new FakeTransport())->replyJson(CardFixtures::RESPONSE, 201);

        $card = Subject::tefip($transport)->card->post(CardFixtures::payment());

        self::assertSame(HttpMethod::Post, $transport->last()->method);
        self::assertSame(Subject::BASE_URL . '/card', $transport->last()->url);
        self::assertSame('c1', $card->id);
        self::assertSame(CardType::Payment, $card->type);
        self::assertSame(CardStatus::Completed, $card->status);
        self::assertSame(150.0, $card->amount);
        self::assertSame('Jantar', $card->description);
        self::assertEquals(new DateTimeImmutable('@1704067200'), $card->createdAt);
        self::assertSame(CardAttemptOutcome::Succeeded, $card->lastAttempt?->outcome);
        self::assertEquals(new DateTimeImmutable('@1704067201'), $card->lastAttempt->finishedAt);
        self::assertSame(150.0, $card->result?->charge?->chargedTotal);
        self::assertSame(['Mesa 12/A'], $card->result->charge->groupReferenceIds);
        self::assertSame(InstallmentType::Single, $card->result->charge->installmentType);
        self::assertNull($card->result->reversal);
    }

    #[Test]
    public function decodesAPendingCardWithoutAttemptOrResult(): void
    {
        $transport = (new FakeTransport())->replyJson(CardFixtures::PENDING_RESPONSE);

        $card = Subject::tefip($transport)->card->get('P1');

        self::assertNull($card->lastAttempt);
        self::assertNull($card->result);
        self::assertNull($card->amount);
        self::assertNull($card->description);
    }

    #[Test]
    public function decodesTheAnswersOfAnAskCard(): void
    {
        $transport = (new FakeTransport())->replyJson(CardFixtures::ANSWERED_RESPONSE);

        $card = Subject::tefip($transport)->card->get('P1');

        self::assertSame('123', $card->result?->answers[0]->value ?? null);
        self::assertSame('123', $card->result->answers[0]->displayValue);
        self::assertFalse($card->result->resolvedExternally);
    }

    #[Test]
    public function decodesTheResultOfAReversalCard(): void
    {
        $transport = (new FakeTransport())->replyJson(CardFixtures::REVERSED_RESPONSE);

        $reversal = Subject::tefip($transport)->card->get('P1')->result?->reversal;

        self::assertSame('a1', $reversal?->transactionReferenceId);
        self::assertTrue($reversal->alreadyReversed);
    }

    #[Test]
    #[DataProvider('actionsByReferenceId')]
    public function percentEncodesTheReferenceId(string $action, HttpMethod $method, string $suffix): void
    {
        $transport = (new FakeTransport())->replyJson(CardFixtures::RESPONSE);
        $card = Subject::tefip($transport)->card;

        match ($action) {
            'get' => $card->get(CardFixtures::REFERENCE_ID),
            'delete' => $card->delete(CardFixtures::REFERENCE_ID),
            default => $card->complete(CardFixtures::REFERENCE_ID),
        };

        self::assertSame($method, $transport->last()->method);
        self::assertSame(Subject::BASE_URL . '/card/' . CardFixtures::ENCODED_REFERENCE_ID . $suffix, $transport->last()->url);
    }

    #[Test]
    #[DataProvider('refusedReferenceIds')]
    public function refusesAReferenceIdThatCannotBeAPathSegment(string $referenceId): void
    {
        $transport = new FakeTransport();

        try {
            Subject::tefip($transport)->card->get($referenceId);
            self::fail('The referenceId was accepted');
        } catch (ValidationException) {
            self::assertSame([], $transport->requests);
        }
    }

    #[Test]
    public function appliesTheConfiguredTimeoutToTheOrderQueue(): void
    {
        $transport = (new FakeTransport())->replyJson(CardFixtures::RESPONSE, 201);

        Subject::tefip($transport, timeout: 5.0)->card->post(CardFixtures::payment());

        self::assertSame(5.0, $transport->last()->timeout);
    }
}
