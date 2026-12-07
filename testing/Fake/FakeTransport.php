<?php

declare(strict_types=1);

namespace TefIP\Testing\Fake;

use Closure;
use Generator;
use RuntimeException;
use TefIP\Internal\JsonCodec;
use TefIP\Transport\Transport;
use TefIP\Transport\TransportRequest;
use TefIP\Transport\TransportResponse;
use Throwable;

final class FakeTransport implements Transport
{
    /** @var list<TransportRequest> */
    public array $requests = [];

    /** @var list<Closure(): TransportResponse> */
    private array $replies = [];

    public function replyJson(mixed $payload, int $status = 200): self
    {
        return $this->replyChunks([JsonCodec::encode($payload)], $status);
    }

    public function replyText(string $text, int $status = 200): self
    {
        return $this->replyChunks([$text], $status);
    }

    /**
     * @param list<string> $chunks
     */
    public function replyChunks(array $chunks, int $status = 200): self
    {
        $this->replies[] = static fn(): TransportResponse => new TransportResponse($status, self::chunks($chunks, null));

        return $this;
    }

    /**
     * @param list<string> $chunks
     */
    public function dropAfter(array $chunks, Throwable $error, int $status = 200): self
    {
        $this->replies[] = static fn(): TransportResponse => new TransportResponse($status, self::chunks($chunks, $error));

        return $this;
    }

    public function fail(Throwable $error): self
    {
        $this->replies[] = static fn(): TransportResponse => throw $error;

        return $this;
    }

    public function send(TransportRequest $request): TransportResponse
    {
        $this->requests[] = $request;
        $reply = array_shift($this->replies);
        if ($reply === null) {
            throw new RuntimeException(\sprintf('FakeTransport has no reply for %s %s', $request->method->value, $request->url));
        }

        return $reply();
    }

    public function last(): TransportRequest
    {
        $request = end($this->requests);
        if ($request === false) {
            throw new RuntimeException('FakeTransport received no request');
        }

        return $request;
    }

    public function lastJson(): mixed
    {
        return JsonCodec::decode((string) $this->last()->body);
    }

    /**
     * @param list<string> $chunks
     * @return Generator<int, string>
     */
    private static function chunks(array $chunks, ?Throwable $error): Generator
    {
        yield from $chunks;
        if ($error !== null) {
            throw $error;
        }
    }
}
