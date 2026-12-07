<?php

declare(strict_types=1);

namespace TefIP\Tests\Contract;

use Closure;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use TefIP\Internal\Call;
use TefIP\Internal\JsonCodec;
use TefIP\Model\Card\CardRequest;
use TefIP\TefIP;
use TefIP\Testing\Contract\ContractCalls;
use TefIP\Testing\Contract\OpenApiSpec;
use TefIP\Testing\Fake\FakeTransport;
use TefIP\Testing\Fixture\LogFixtures;
use TefIP\Testing\Subject;
use TefIP\Transport\TransportRequest;

final class OpenApiContractTest extends TestCase
{
    private static ?OpenApiSpec $spec = null;

    /**
     * @return iterable<string, array{Closure(TefIP): mixed, mixed, int}>
     */
    public static function calls(): iterable
    {
        yield from ContractCalls::all();
    }

    /**
     * @return iterable<string, array{CardRequest}>
     */
    public static function cardOrders(): iterable
    {
        foreach (ContractCalls::cardOrders() as $name => $order) {
            yield $name => [$order];
        }
    }

    #[Test]
    public function coversEveryOperationOfTheSpec(): void
    {
        $covered = [];
        foreach (ContractCalls::all() as [$call, $reply, $status]) {
            $covered[] = self::operationOf(self::send($call, $reply, $status));
        }
        $covered = array_values(array_unique($covered));
        sort($covered);

        self::assertSame(self::spec()->operations(), $covered);
    }

    /**
     * @param Closure(TefIP): mixed $call
     */
    #[Test]
    #[DataProvider('calls')]
    public function sendsARequestTheSpecAccepts(Closure $call, mixed $reply, int $status): void
    {
        $request = self::send($call, $reply, $status);
        $operation = self::operationOf($request);
        $contentType = $request->headers['Content-Type'];

        if ($request->body !== null) {
            self::assertContains($contentType, self::spec()->requestContentTypes($operation));
        }
        if ($request->body !== null && $contentType === Call::JSON) {
            self::assertNull(self::spec()->requestErrors($operation, $request->body));
        }
        self::assertSame([], array_diff(self::queryNames($request), self::spec()->queryParameters($operation)));
        if (isset($request->headers['X-Caller-Name'])) {
            self::assertMatchesRegularExpression('~' . self::spec()->headerPattern($operation, 'X-Caller-Name') . '~', $request->headers['X-Caller-Name']);
        }
    }

    /**
     * @param Closure(TefIP): mixed $call
     */
    #[Test]
    #[DataProvider('calls')]
    public function decodesAResponseTheSpecDescribes(Closure $call, mixed $reply, int $status): void
    {
        if ($reply === ContractCalls::RAW) {
            self::assertNull(self::spec()->schemaErrors('LogEntry', JsonCodec::encode(LogFixtures::ROW)));

            return;
        }
        $operation = self::operationOf(self::send($call, $reply, $status));

        self::assertNull(self::spec()->responseErrors($operation, $status, JsonCodec::encode($reply)));
    }

    #[Test]
    #[DataProvider('cardOrders')]
    public function buildsCardOrdersTheSpecAccepts(CardRequest $order): void
    {
        self::assertNull(self::spec()->requestErrors('POST /card', JsonCodec::encode($order)));
    }

    #[Test]
    public function refusesABodyTheSpecDoesNotAccept(): void
    {
        self::assertNotNull(self::spec()->requestErrors('POST /card', ContractCalls::CARD_ORDER_WITH_TEXT_AMOUNT));
        self::assertNotNull(self::spec()->responseErrors('GET /sale', 200, ContractCalls::COUPON_WITHOUT_SUMMARY));
    }

    private static function spec(): OpenApiSpec
    {
        return self::$spec ??= OpenApiSpec::load();
    }

    /**
     * @param Closure(TefIP): mixed $call
     */
    private static function send(Closure $call, mixed $reply, int $status): TransportRequest
    {
        $transport = new FakeTransport();
        $reply === ContractCalls::RAW ? $transport->replyChunks(LogFixtures::SSE_CHUNKS, $status) : $transport->replyJson($reply, $status);
        $call(Subject::tefip($transport));

        return $transport->last();
    }

    private static function operationOf(TransportRequest $request): string
    {
        $path = (string) parse_url($request->url, \PHP_URL_PATH);

        return self::spec()->operationFor($request->method->value, $path);
    }

    /**
     * @return list<string>
     */
    private static function queryNames(TransportRequest $request): array
    {
        parse_str((string) parse_url($request->url, \PHP_URL_QUERY), $query);

        return array_map(strval(...), array_keys($query));
    }
}
