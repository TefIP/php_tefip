<?php

declare(strict_types=1);

namespace TefIP\Tests\Resource;

use Closure;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use TefIP\Exception\RequestException;
use TefIP\Exception\TefIPException;
use TefIP\Exception\UnexpectedResponseException;
use TefIP\TefIP;
use TefIP\Testing\Fake\FakeTransport;
use TefIP\Testing\Fixture\DeviceFixtures;
use TefIP\Testing\Fixture\TransactionFixtures;
use TefIP\Testing\Subject;
use TefIP\Transport\TransportException;

final class MoneyOutcomeTest extends TestCase
{
    /**
     * @return iterable<string, array{Closure(TefIP): mixed}>
     */
    public static function moneyCalls(): iterable
    {
        yield 'charge' => [static fn(TefIP $tefip): mixed => $tefip->transaction->post(TransactionFixtures::request())];
        yield 'reversal' => [static fn(TefIP $tefip): mixed => $tefip->reversal->post(TransactionFixtures::REFERENCE_ID)];
    }

    /**
     * @return iterable<string, array{Closure(TefIP): mixed, int}>
     */
    public static function unknownStatuses(): iterable
    {
        foreach (self::moneyCalls() as $name => [$call]) {
            foreach ([408, 500, 502, 504] as $status) {
                yield "$name $status" => [$call, $status];
            }
        }
    }

    /**
     * @return iterable<string, array{Closure(TefIP): mixed, int}>
     */
    public static function knownStatuses(): iterable
    {
        foreach (self::moneyCalls() as $name => [$call]) {
            foreach ([400, 401, 403, 404, 409] as $status) {
                yield "$name $status" => [$call, $status];
            }
        }
    }

    /**
     * @return iterable<string, array{Closure(TefIP): mixed, string}>
     */
    public static function proxyUnavailableBodies(): iterable
    {
        foreach (self::moneyCalls() as $name => [$call]) {
            yield "$name text" => [$call, 'Service Unavailable'];
            yield "$name empty" => [$call, ''];
            yield "$name message without code" => [$call, '{"message":"x"}'];
            yield "$name code as text" => [$call, '{"code":"503","message":"x"}'];
        }
    }

    /**
     * @param Closure(TefIP): mixed $call
     */
    #[Test]
    #[DataProvider('unknownStatuses')]
    public function isUnknownOnATimeoutOrServerErrorStatus(Closure $call, int $status): void
    {
        $transport = (new FakeTransport())->replyText('x', $status);

        self::assertTrue($this->failureOf($call, $transport)->outcomeUnknown);
        self::assertCount(1, $transport->requests);
    }

    /**
     * @param Closure(TefIP): mixed $call
     */
    #[Test]
    #[DataProvider('knownStatuses')]
    public function isKnownOnAClientErrorStatus(Closure $call, int $status): void
    {
        $transport = (new FakeTransport())->replyJson(DeviceFixtures::REFUSED_ERROR, $status);

        $failure = $this->failureOf($call, $transport);

        self::assertInstanceOf(RequestException::class, $failure);
        self::assertFalse($failure->outcomeUnknown);
        self::assertSame($status, $failure->statusCode);
    }

    /**
     * @param Closure(TefIP): mixed $call
     */
    #[Test]
    #[DataProvider('moneyCalls')]
    public function isKnownOnA503SentByTheTerminal(Closure $call): void
    {
        $transport = (new FakeTransport())->replyJson(DeviceFixtures::BUSY_ERROR, 503);

        self::assertFalse($this->failureOf($call, $transport)->outcomeUnknown);
    }

    /**
     * @param Closure(TefIP): mixed $call
     */
    #[Test]
    #[DataProvider('proxyUnavailableBodies')]
    public function isUnknownOnA503FromAProxy(Closure $call, string $body): void
    {
        $transport = (new FakeTransport())->replyText($body, 503);

        self::assertTrue($this->failureOf($call, $transport)->outcomeUnknown);
    }

    /**
     * @param Closure(TefIP): mixed $call
     */
    #[Test]
    #[DataProvider('moneyCalls')]
    public function isUnknownWhenTheConnectionFails(Closure $call): void
    {
        $transport = (new FakeTransport())->fail(new TransportException('Connection reset'));

        $failure = $this->failureOf($call, $transport);

        self::assertInstanceOf(RequestException::class, $failure);
        self::assertSame(RequestException::UNREACHABLE, $failure->statusCode);
        self::assertTrue($failure->outcomeUnknown);
    }

    /**
     * @param Closure(TefIP): mixed $call
     */
    #[Test]
    #[DataProvider('moneyCalls')]
    public function isUnknownWhenATransportOfTheCallerThrowsAnything(Closure $call): void
    {
        $transport = (new FakeTransport())->fail(new RuntimeException('boom'));

        self::assertTrue($this->failureOf($call, $transport)->outcomeUnknown);
    }

    /**
     * @param Closure(TefIP): mixed $call
     */
    #[Test]
    #[DataProvider('moneyCalls')]
    public function isUnknownWhenTheConnectionDropsDuringAnApprovedResponse(Closure $call): void
    {
        $transport = (new FakeTransport())->dropAfter(['{"nsu":'], new TransportException('Connection reset'));

        self::assertTrue($this->failureOf($call, $transport)->outcomeUnknown);
    }

    /**
     * @param Closure(TefIP): mixed $call
     */
    #[Test]
    #[DataProvider('moneyCalls')]
    public function isUnknownWhenTheApprovedResponseIsUnreadable(Closure $call): void
    {
        $transport = (new FakeTransport())->replyText('{"nsu":');

        $failure = $this->failureOf($call, $transport);

        self::assertInstanceOf(UnexpectedResponseException::class, $failure);
        self::assertTrue($failure->outcomeUnknown);
    }

    /**
     * @param Closure(TefIP): mixed $call
     */
    #[Test]
    #[DataProvider('moneyCalls')]
    public function isUnknownWhenTheApprovedResponseIsNotAnObject(Closure $call): void
    {
        $transport = (new FakeTransport())->replyJson(['x']);

        self::assertTrue($this->failureOf($call, $transport)->outcomeUnknown);
    }

    /**
     * @param Closure(TefIP): mixed $call
     */
    #[Test]
    #[DataProvider('moneyCalls')]
    public function ignoresTheConfiguredTimeout(Closure $call): void
    {
        $transport = (new FakeTransport())->replyJson(TransactionFixtures::RESPONSE);

        $call(Subject::tefip($transport, timeout: 5.0));

        self::assertNull($transport->last()->timeout);
    }

    #[Test]
    public function usesTheTimeoutPassedToTheCharge(): void
    {
        $transport = (new FakeTransport())->replyJson(TransactionFixtures::RESPONSE);

        Subject::tefip($transport, timeout: 5.0)->transaction->post(TransactionFixtures::request(), timeout: 120.0);

        self::assertSame(120.0, $transport->last()->timeout);
    }

    #[Test]
    public function usesTheTimeoutPassedToTheReversal(): void
    {
        $transport = (new FakeTransport())->replyJson(TransactionFixtures::RESPONSE);

        Subject::tefip($transport)->reversal->post(TransactionFixtures::REFERENCE_ID, timeout: 60.0);

        self::assertSame(60.0, $transport->last()->timeout);
    }

    #[Test]
    public function leavesTheOutcomeUnknownWhenThePassedTimeoutExpires(): void
    {
        $transport = (new FakeTransport())->fail(TransportException::timedOut(1.0));

        $failure = $this->failureOf(static fn(TefIP $tefip): mixed => $tefip->transaction->post(TransactionFixtures::request(), timeout: 1.0), $transport);

        self::assertInstanceOf(RequestException::class, $failure);
        self::assertSame(RequestException::UNREACHABLE, $failure->statusCode);
        self::assertTrue($failure->outcomeUnknown);
    }

    #[Test]
    public function keepsAQueryFailureKnown(): void
    {
        $transport = (new FakeTransport())->replyText('x', 500);

        $failure = $this->failureOf(static fn(TefIP $tefip): mixed => $tefip->transaction->get(TransactionFixtures::REFERENCE_ID), $transport);

        self::assertFalse($failure->outcomeUnknown);
    }

    /**
     * @param Closure(TefIP): mixed $call
     */
    private function failureOf(Closure $call, FakeTransport $transport): RequestException|UnexpectedResponseException
    {
        try {
            $call(Subject::tefip($transport));
        } catch (RequestException|UnexpectedResponseException $exception) {
            return $exception;
        } catch (TefIPException $exception) {
            self::fail('Unexpected ' . $exception::class);
        }
        self::fail('The call did not fail');
    }
}
