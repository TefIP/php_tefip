<?php

declare(strict_types=1);

namespace TefIP\Tests\Transport;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use TefIP\Internal\JsonCodec;
use TefIP\Testing\Server\LocalServer;
use TefIP\Transport\CurlTransport;
use TefIP\Transport\HttpMethod;
use TefIP\Transport\TransportException;
use TefIP\Transport\TransportRequest;
use TefIP\Transport\TransportResponse;

final class CurlTransportTest extends TestCase
{
    private LocalServer $server;

    protected function setUp(): void
    {
        $this->server = LocalServer::start(\dirname(__DIR__, 2) . '/testing/Server/router.php');
    }

    protected function tearDown(): void
    {
        $this->server->stop();
    }

    #[Test]
    public function sendsMethodHeadersAndBodyAndReturnsStatusAndBody(): void
    {
        $response = $this->send(HttpMethod::Patch, '/echo', ['X-A' => '1', 'Content-Type' => 'application/json'], 'ção');

        self::assertSame(201, $response->status);
        $echo = $this->echoOf($response);
        self::assertSame('PATCH', $echo['method']);
        self::assertSame('1', $echo['headerA']);
        self::assertSame('ção', $echo['body']);
    }

    #[Test]
    public function sendsAnEmptyBodyWithAPostWithoutContent(): void
    {
        $echo = $this->echoOf($this->send(HttpMethod::Post, '/echo'));

        self::assertSame('POST', $echo['method']);
        self::assertSame('0', $echo['contentLength']);
        self::assertSame('', $echo['body']);
    }

    #[Test]
    public function sendsALargeBodyWithoutWaitingFor100Continue(): void
    {
        $body = str_repeat('x', 4096);

        $echo = $this->echoOf($this->send(HttpMethod::Post, '/echo', [], $body));

        self::assertNull($echo['expect']);
        self::assertSame($body, $echo['body']);
    }

    #[Test]
    public function keepsTheQueryString(): void
    {
        $echo = $this->echoOf($this->send(HttpMethod::Get, '/echo?showCloseButton=false'));

        self::assertSame('/echo?showCloseButton=false', $echo['uri']);
    }

    #[Test]
    public function opensANewConnectionForEveryRequest(): void
    {
        $first = $this->echoOf($this->send(HttpMethod::Get, '/echo'));
        $second = $this->echoOf($this->send(HttpMethod::Get, '/echo'));

        self::assertNotSame($first['remotePort'], $second['remotePort']);
    }

    #[Test]
    public function neverFollowsARedirect(): void
    {
        $response = $this->send(HttpMethod::Post, '/redirect', [], 'x');

        self::assertSame(307, $response->status);
        self::assertSame('redirect', implode('', [...$response->body]));
    }

    #[Test]
    public function returnsAnErrorStatusWithItsBody(): void
    {
        $response = $this->send(HttpMethod::Get, '/status');

        self::assertSame(503, $response->status);
        self::assertSame('{"code":503,"message":"busy"}', implode('', [...$response->body]));
    }

    #[Test]
    public function throwsTransportExceptionWhenTheServerCannotBeReached(): void
    {
        $this->expectException(TransportException::class);

        (new CurlTransport())->send(new TransportRequest(HttpMethod::Get, 'http://127.0.0.1:' . LocalServer::freePort() . '/', []));
    }

    #[Test]
    public function throwsTransportExceptionWhenTheTimeoutExpiresBeforeTheResponse(): void
    {
        $this->expectException(TransportException::class);
        $this->expectExceptionMessage('Request timed out after 0.2 seconds');

        $this->send(HttpMethod::Get, '/hang', timeout: 0.2);
    }

    #[Test]
    public function streamsTheBodyPastTheTimeoutWhenItCoversOnlyTheHeaders(): void
    {
        $response = $this->send(HttpMethod::Get, '/stream', timeout: 1.0, timeoutCoversBody: false);

        self::assertSame("a\nb\n", implode('', [...$response->body]));
    }

    #[Test]
    public function throwsTransportExceptionWhenTheTimeoutExpiresDuringTheBody(): void
    {
        $response = $this->send(HttpMethod::Get, '/stream', timeout: 1.0);

        $this->expectException(TransportException::class);

        self::fail('The whole body arrived: ' . implode('', [...$response->body]));
    }

    #[Test]
    public function deliversTheFirstChunkOfAStreamBeforeTheResponseEnds(): void
    {
        $response = $this->send(HttpMethod::Get, '/stream', timeoutCoversBody: false);
        $started = hrtime(true);

        foreach ($response->body as $chunk) {
            self::assertStringStartsWith('a', $chunk);
            break;
        }

        self::assertLessThan(1_000_000_000, hrtime(true) - $started);
    }

    /**
     * @param array<string, string> $headers
     */
    private function send(
        HttpMethod $method,
        string $path,
        array $headers = [],
        ?string $body = null,
        ?float $timeout = null,
        bool $timeoutCoversBody = true,
    ): TransportResponse {
        $url = $this->server->url . $path;

        return (new CurlTransport())->send(new TransportRequest($method, $url, $headers, $body, $timeout, $timeoutCoversBody));
    }

    /**
     * @return array<string, mixed>
     */
    private function echoOf(TransportResponse $response): array
    {
        $echo = JsonCodec::decode(implode('', [...$response->body]));
        self::assertIsArray($echo);

        /** @var array<string, mixed> $echo */
        return $echo;
    }
}
