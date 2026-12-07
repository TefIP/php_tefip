<?php

declare(strict_types=1);

namespace TefIP\Tests;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use TefIP\Exception\RequestException;
use TefIP\Exception\UnexpectedResponseException;
use TefIP\Exception\ValidationException;
use TefIP\TefIP;
use TefIP\Testing\Fake\FakeTransport;
use TefIP\Testing\Fixture\DeviceFixtures;
use TefIP\Testing\Subject;
use TefIP\Transport\HttpMethod;
use TefIP\Transport\TransportException;

final class TefIPTest extends TestCase
{
    /**
     * @return iterable<string, array{string}>
     */
    public static function invalidBaseUrls(): iterable
    {
        yield 'no scheme' => ['127.0.0.1:9050'];
        yield 'ftp' => ['ftp://127.0.0.1'];
        yield 'credentials' => ['http://user:secret@127.0.0.1:9050'];
        yield 'query' => ['http://127.0.0.1:9050?a=1'];
        yield 'fragment' => ['http://127.0.0.1:9050#a'];
        yield 'no host' => ['http://'];
    }

    #[Test]
    public function uses127001Port9050WhenNoBaseUrlIsGiven(): void
    {
        $transport = (new FakeTransport())->replyJson(DeviceFixtures::STATUS);

        (new TefIP(transport: $transport))->status->get();

        self::assertSame('http://127.0.0.1:9050/status', $transport->last()->url);
    }

    #[Test]
    public function ignoresTrailingSlashesInTheBaseUrl(): void
    {
        $transport = (new FakeTransport())->replyJson(DeviceFixtures::STATUS);

        Subject::tefip($transport, baseUrl: Subject::BASE_URL . '//')->status->get();

        self::assertSame(Subject::BASE_URL . '/status', $transport->last()->url);
    }

    #[Test]
    public function keepsThePathOfARelayBaseUrl(): void
    {
        $transport = (new FakeTransport())->replyJson(DeviceFixtures::STATUS);

        Subject::tefip($transport, baseUrl: 'https://relay.example.com/t/ABCDE12345/')->status->get();

        self::assertSame('https://relay.example.com/t/ABCDE12345/status', $transport->last()->url);
    }

    #[Test]
    #[DataProvider('invalidBaseUrls')]
    public function throwsValidationExceptionForABaseUrlItCannotUse(string $baseUrl): void
    {
        $this->expectException(ValidationException::class);

        Subject::tefip(new FakeTransport(), baseUrl: $baseUrl);
    }

    #[Test]
    public function keepsTheCredentialsOfARefusedBaseUrlOutOfTheMessage(): void
    {
        try {
            Subject::tefip(new FakeTransport(), baseUrl: 'http://user:secret@127.0.0.1:9050');
            self::fail('The base URL was accepted');
        } catch (ValidationException $exception) {
            self::assertStringNotContainsString('secret', $exception->getMessage());
        }
    }

    #[Test]
    public function sendsBasicAuthEncodedAsUtf8(): void
    {
        $transport = (new FakeTransport())->replyJson(DeviceFixtures::STATUS);

        Subject::tefip($transport, username: DeviceFixtures::USERNAME, password: DeviceFixtures::PASSWORD)->status->get();

        $expected = 'Basic ' . base64_encode(DeviceFixtures::USERNAME . ':' . DeviceFixtures::PASSWORD);
        self::assertSame($expected, $transport->last()->headers['Authorization']);
    }

    #[Test]
    public function sendsNoAuthorizationWhenACredentialIsMissing(): void
    {
        $transport = (new FakeTransport())->replyJson(DeviceFixtures::STATUS);

        Subject::tefip($transport, username: DeviceFixtures::USERNAME)->status->get();

        self::assertArrayNotHasKey('Authorization', $transport->last()->headers);
    }

    #[Test]
    public function sendsCustomHeaders(): void
    {
        $transport = (new FakeTransport())->replyJson(DeviceFixtures::STATUS);

        Subject::tefip($transport, headers: ['X-Store' => '1'])->status->get();

        self::assertSame('1', $transport->last()->headers['X-Store']);
    }

    #[Test]
    public function throwsValidationExceptionForAHeaderWithALineBreak(): void
    {
        $this->expectException(ValidationException::class);

        Subject::tefip(new FakeTransport(), headers: ['X-Store' => "1\r\nX-Other: 2"]);
    }

    #[Test]
    public function hidesTheCredentialsFromVarDump(): void
    {
        $tefip = Subject::tefip(new FakeTransport(), username: DeviceFixtures::USERNAME, password: DeviceFixtures::PASSWORD, headers: ['X-Token' => 'token-value']);

        ob_start();
        var_dump($tefip);
        $dump = (string) ob_get_clean();

        self::assertStringNotContainsString(DeviceFixtures::PASSWORD, $dump);
        self::assertStringNotContainsString(base64_encode(DeviceFixtures::USERNAME . ':' . DeviceFixtures::PASSWORD), $dump);
        self::assertStringNotContainsString('token-value', $dump);
        self::assertStringContainsString('X-Token', $dump);
    }

    #[Test]
    public function hidesTheCredentialsFromPrintR(): void
    {
        $tefip = Subject::tefip(new FakeTransport(), username: DeviceFixtures::USERNAME, password: DeviceFixtures::PASSWORD);

        self::assertStringNotContainsString(DeviceFixtures::PASSWORD, print_r($tefip, true));
    }

    #[Test]
    public function exposesTheStatusTheServerMessageAndTheRawBody(): void
    {
        $transport = (new FakeTransport())->replyJson(DeviceFixtures::CONFLICT_ERROR, 409);

        $exception = $this->requestExceptionOf(Subject::tefip($transport));

        self::assertSame(409, $exception->statusCode);
        self::assertSame(409, $exception->getCode());
        self::assertSame(DeviceFixtures::CONFLICT_ERROR['message'], $exception->getMessage());
        self::assertStringContainsString('409', (string) $exception->rawBody);
        self::assertFalse($exception->outcomeUnknown);
    }

    #[Test]
    public function keepsTheStatusOfAPlainText401(): void
    {
        $transport = (new FakeTransport())->replyText('Unauthorized', 401);

        $exception = $this->requestExceptionOf(Subject::tefip($transport));

        self::assertSame(401, $exception->statusCode);
        self::assertSame('Unauthorized', $exception->rawBody);
        self::assertSame('Unauthorized', $exception->getMessage());
    }

    #[Test]
    public function describesAnErrorResponseWithAnEmptyBody(): void
    {
        $transport = (new FakeTransport())->replyText('', 404);

        self::assertSame('HTTP 404', $this->requestExceptionOf(Subject::tefip($transport))->getMessage());
    }

    #[Test]
    public function usesStatusMinusOneWhenTheTerminalCannotBeReached(): void
    {
        $transport = (new FakeTransport())->fail(new TransportException('Could not connect to the terminal'));

        $exception = $this->requestExceptionOf(Subject::tefip($transport));

        self::assertSame(-1, $exception->statusCode);
        self::assertSame('Could not connect to the terminal', $exception->getMessage());
        self::assertInstanceOf(TransportException::class, $exception->getPrevious());
    }

    #[Test]
    public function keepsTheMessageOfAForeignTransportErrorOutOfTheException(): void
    {
        $transport = (new FakeTransport())->fail(new RuntimeException('http://user:secret@127.0.0.1 failed'));

        $exception = $this->requestExceptionOf(Subject::tefip($transport));

        self::assertSame(-1, $exception->statusCode);
        self::assertStringNotContainsString('secret', $exception->getMessage());
    }

    #[Test]
    public function usesStatusMinusOneWhenTheConnectionDropsDuringTheBody(): void
    {
        $transport = (new FakeTransport())->dropAfter(['{"sta'], new TransportException('Connection lost'));

        self::assertSame(-1, $this->requestExceptionOf(Subject::tefip($transport))->statusCode);
    }

    #[Test]
    public function throwsUnexpectedResponseExceptionWhenASuccessBodyIsNotJson(): void
    {
        $transport = (new FakeTransport())->replyText('<html>');

        $this->expectException(UnexpectedResponseException::class);

        Subject::tefip($transport)->status->get();
    }

    #[Test]
    public function throwsUnexpectedResponseExceptionWhenASuccessBodyMissesAField(): void
    {
        $transport = (new FakeTransport())->replyJson(['status' => 'running']);

        $this->expectException(UnexpectedResponseException::class);

        Subject::tefip($transport)->status->get();
    }

    #[Test]
    public function neverSendsASecondRequestAfterAFailure(): void
    {
        $transport = (new FakeTransport())->replyText('boom', 500);

        $this->requestExceptionOf(Subject::tefip($transport));

        self::assertCount(1, $transport->requests);
    }

    #[Test]
    public function waitsWithoutATimeLimitByDefault(): void
    {
        $transport = (new FakeTransport())->replyJson(DeviceFixtures::STATUS);

        Subject::tefip($transport)->status->get();

        self::assertNull($transport->last()->timeout);
    }

    #[Test]
    public function appliesTheConfiguredTimeout(): void
    {
        $transport = (new FakeTransport())->replyJson(DeviceFixtures::STATUS);

        Subject::tefip($transport, timeout: 5.0)->status->get();

        self::assertSame(5.0, $transport->last()->timeout);
        self::assertTrue($transport->last()->timeoutCoversBody);
    }

    #[Test]
    public function prefersThePerCallTimeout(): void
    {
        $transport = (new FakeTransport())->replyJson(DeviceFixtures::STATUS);

        Subject::tefip($transport, timeout: 5.0)->status->get(timeout: 1.5);

        self::assertSame(1.5, $transport->last()->timeout);
    }

    #[Test]
    public function throwsValidationExceptionForATimeoutThatIsNotPositive(): void
    {
        $this->expectException(ValidationException::class);

        Subject::tefip(new FakeTransport(), timeout: 0.0);
    }

    #[Test]
    public function sendsStatusInfoAndRestart(): void
    {
        $transport = (new FakeTransport())->replyJson(DeviceFixtures::STATUS)->replyJson(DeviceFixtures::INFO)->replyJson(DeviceFixtures::STATUS);
        $tefip = Subject::tefip($transport);

        $status = $tefip->status->get();
        $info = $tefip->info->get();
        $tefip->restart->post();

        self::assertSame('running', $status->status);
        self::assertSame(1, $status->uptimeSeconds);
        self::assertSame('2026-01-01T00:00:00Z', $status->startedAt);
        self::assertSame('TEF IP', $info->appName);
        self::assertTrue($info->isActive);
        self::assertFalse($info->isBusy);
        self::assertSame([HttpMethod::Get, HttpMethod::Get, HttpMethod::Post], array_map(static fn($request) => $request->method, $transport->requests));
        self::assertSame(Subject::BASE_URL . '/restart', $transport->last()->url);
    }

    private function requestExceptionOf(TefIP $tefip): RequestException
    {
        try {
            $tefip->status->get();
        } catch (RequestException $exception) {
            return $exception;
        }
        self::fail('No RequestException was thrown');
    }
}
