<?php

declare(strict_types=1);

namespace TefIP\Internal;

use Generator;
use JsonException;
use TefIP\Exception\RequestException;
use TefIP\Exception\TefIPException;
use TefIP\Exception\UnexpectedResponseException;
use TefIP\Transport\Transport;
use TefIP\Transport\TransportException;
use TefIP\Transport\TransportRequest;
use TefIP\Transport\TransportResponse;
use Throwable;
use UnexpectedValueException;
use ValueError;

final class Requester
{
    private const REDACTED = '[redacted]';

    /**
     * @param array<string, string> $headers
     */
    public function __construct(
        private readonly string $baseUrl,
        private readonly array $headers,
        private readonly ?float $timeout,
        private readonly Transport $transport,
    ) {}

    /**
     * @template T
     * @param callable(mixed): T $decode
     * @return T
     */
    public function json(Call $call, ?float $timeout, callable $decode): mixed
    {
        $text = $this->bytes($call, $timeout);
        try {
            return $decode(JsonCodec::decode($text));
        } catch (JsonException|UnexpectedValueException|ValueError $exception) {
            throw new UnexpectedResponseException($exception, $call->movesMoney);
        }
    }

    public function bytes(Call $call, ?float $timeout): string
    {
        $response = $this->open($call, $this->timeLimit($call, $timeout), true);
        try {
            return implode('', [...$response->body]);
        } catch (Throwable $exception) {
            throw $this->unreachable($exception, $call);
        }
    }

    /**
     * @return Generator<int, string>
     */
    public function lines(Call $call, ?float $timeout): Generator
    {
        $response = $this->open($call, $this->timeLimit($call, $timeout), false);
        try {
            yield from LineSplitter::split($response->body);
        } catch (TefIPException $exception) {
            throw $exception;
        } catch (Throwable $exception) {
            throw $this->unreachable($exception, $call);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function __debugInfo(): array
    {
        return [
            'baseUrl' => $this->baseUrl,
            'headers' => array_fill_keys(array_keys($this->headers), self::REDACTED),
            'timeout' => $this->timeout,
            'transport' => $this->transport::class,
        ];
    }

    private function timeLimit(Call $call, ?float $timeout): ?float
    {
        if ($call->movesMoney || $call->waitsForPerson) {
            return $timeout;
        }

        return $timeout ?? $this->timeout;
    }

    private function open(Call $call, ?float $timeout, bool $timeoutCoversBody): TransportResponse
    {
        try {
            $response = $this->transport->send($this->toTransportRequest($call, $timeout, $timeoutCoversBody));
        } catch (Throwable $exception) {
            throw $this->unreachable($exception, $call);
        }
        if ($response->status >= 200 && $response->status < 300) {
            return $response;
        }

        throw StatusError::from($response, $call->movesMoney);
    }

    private function toTransportRequest(Call $call, ?float $timeout, bool $timeoutCoversBody): TransportRequest
    {
        return new TransportRequest(
            method: $call->method,
            url: $this->baseUrl . $call->path . $call->queryString(),
            headers: ['Content-Type' => $call->contentType, ...$this->headers, ...$call->headers],
            body: $call->body,
            timeout: $timeout,
            timeoutCoversBody: $timeoutCoversBody,
        );
    }

    private function unreachable(Throwable $exception, Call $call): RequestException
    {
        $message = $exception instanceof TransportException
            ? $exception->getMessage()
            : \sprintf('The transport failed with %s', $exception::class);

        return new RequestException($message, RequestException::UNREACHABLE, null, $call->movesMoney, $exception);
    }
}
