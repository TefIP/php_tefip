<?php

declare(strict_types=1);

namespace TefIP\Tests\EndToEnd;

use DateTimeImmutable;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use TefIP\Enum\CardStatus;
use TefIP\Enum\CardType;
use TefIP\Enum\LogSource;
use TefIP\Enum\PaymentMethod;
use TefIP\Enum\TransactionOrigin;
use TefIP\Enum\TransactionStatus;
use TefIP\Exception\RequestException;
use TefIP\Model\Log\LogFilter;
use TefIP\Testing\EndToEnd\EndToEndFixtures;
use TefIP\Testing\EndToEnd\RealServer;

final class RealServerTest extends TestCase
{
    protected function setUp(): void
    {
        if (RealServer::url() === null) {
            self::markTestSkipped(RealServer::URL_VARIABLE . ' is not set');
        }
    }

    #[Test]
    public function readsTheStatusAndTheInfo(): void
    {
        $tefip = RealServer::client();

        self::assertGreaterThanOrEqual(0, $tefip->status->get()->uptimeSeconds);
        self::assertFalse($tefip->info->get()->isBusy);
    }

    #[Test]
    public function chargesOnceReadsTheRowBackAndReversesIt(): void
    {
        $tefip = RealServer::client();
        $before = time();

        $tefip->transaction->post(EndToEndFixtures::charge(), callerName: EndToEndFixtures::CALLER_NAME);
        $stored = $tefip->transaction->get(EndToEndFixtures::CHARGE_REFERENCE_ID);

        self::assertSame(EndToEndFixtures::CHARGE_REFERENCE_ID, $stored->referenceId);
        self::assertSame(300.0, $stored->amount);
        self::assertSame(PaymentMethod::Credit, $stored->type);
        self::assertSame(TransactionStatus::Paid, $stored->transactionStatus);
        self::assertSame(TransactionOrigin::Api, $stored->chargeOrigin);
        self::assertSame(EndToEndFixtures::CALLER_NAME, $stored->chargeIdentification);
        self::assertInstanceOf(DateTimeImmutable::class, $stored->createdAt);
        self::assertGreaterThanOrEqual($before - 5, $stored->createdAt->getTimestamp());
        self::assertLessThanOrEqual(time() + 5, $stored->createdAt->getTimestamp());
        self::assertContains(EndToEndFixtures::CHARGE_REFERENCE_ID, array_map(static fn($row) => $row->referenceId, $tefip->transaction->getAll()));

        try {
            $tefip->transaction->post(EndToEndFixtures::charge(), callerName: EndToEndFixtures::CALLER_NAME);
            self::fail('The terminal accepted a repeated referenceId');
        } catch (RequestException $exception) {
            self::assertSame(403, $exception->statusCode);
            self::assertFalse($exception->outcomeUnknown);
        }

        $tefip->reversal->post(EndToEndFixtures::CHARGE_REFERENCE_ID, callerName: EndToEndFixtures::REVERSAL_CALLER_NAME);
        $reversed = $tefip->transaction->get(EndToEndFixtures::CHARGE_REFERENCE_ID);

        self::assertSame(TransactionStatus::Cancelled, $reversed->transactionStatus);
        self::assertSame(EndToEndFixtures::REVERSAL_CALLER_NAME, $reversed->reversalIdentification);
        self::assertInstanceOf(DateTimeImmutable::class, $reversed->cancelledAt);
    }

    #[Test]
    public function keepsAReferenceIdWithSpaceAndSlashOnTheOrderQueue(): void
    {
        $tefip = RealServer::client();

        $created = $tefip->card->post(EndToEndFixtures::paymentCard());
        $again = $tefip->card->post(EndToEndFixtures::paymentCard());
        $read = $tefip->card->get(EndToEndFixtures::CARD_REFERENCE_ID);
        $cancelled = $tefip->card->delete(EndToEndFixtures::CARD_REFERENCE_ID);

        self::assertSame(EndToEndFixtures::CARD_REFERENCE_ID, $created->referenceId);
        self::assertSame($created->id, $again->id);
        self::assertSame($created->id, $read->id);
        self::assertSame(CardType::Payment, $read->type);
        self::assertSame(150.9, $read->amount);
        self::assertSame(CardStatus::Pending, $read->status);
        self::assertSame(CardStatus::Cancelled, $cancelled->status);
    }

    #[Test]
    public function completesAnOrderResolvedOutsideTheTerminal(): void
    {
        $tefip = RealServer::client();
        $tefip->card->post(EndToEndFixtures::printCard());

        $completed = $tefip->card->complete(EndToEndFixtures::PRINT_CARD_REFERENCE_ID);

        self::assertSame(CardStatus::Completed, $completed->status);
        self::assertTrue($completed->result?->resolvedExternally);
    }

    #[Test]
    public function readsTheLogsTheTerminalRecorded(): void
    {
        $tefip = RealServer::client();
        $tefip->status->get();

        $logs = $tefip->log->getAll(new LogFilter(source: LogSource::Http, limit: 5), includeDetails: false);
        $zip = $tefip->log->downloadZip(new LogFilter(limit: 5));

        self::assertNotSame([], $logs);
        self::assertSame(LogSource::Http, $logs[0]->source);
        self::assertStringStartsWith('PK', $zip);
    }

    #[Test]
    public function streamsTheLogsAsTheyArrive(): void
    {
        foreach (RealServer::client()->log->stream(timeout: RealServer::TIMEOUT) as $entry) {
            self::assertSame(LogSource::Http, $entry->source);
            self::assertGreaterThan(0, $entry->id);

            return;
        }

        self::fail('The stream ended without an event');
    }

    #[Test]
    public function keepsTheStatusOfAPlainTextUnauthorizedAnswer(): void
    {
        try {
            RealServer::anonymousClient()->status->get();
            self::fail('The terminal answered without credentials');
        } catch (RequestException $exception) {
            self::assertSame(401, $exception->statusCode);
            self::assertFalse($exception->outcomeUnknown);
        }
    }

    #[Test]
    #[Group('busy')]
    public function treatsTheBusyAnswerOfTheTerminalAsKnown(): void
    {
        $tefip = RealServer::client();

        try {
            $tefip->transaction->post(EndToEndFixtures::busyCharge());
            self::fail('The terminal charged while busy');
        } catch (RequestException $exception) {
            self::assertSame(503, $exception->statusCode);
            self::assertFalse($exception->outcomeUnknown);
        }
        self::assertTrue($tefip->info->get()->isBusy);
    }
}
