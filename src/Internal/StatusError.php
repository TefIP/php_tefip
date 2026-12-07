<?php

declare(strict_types=1);

namespace TefIP\Internal;

use JsonException;
use TefIP\Exception\RequestException;
use TefIP\Transport\TransportResponse;
use Throwable;

final class StatusError
{
    private const TERMINAL_BUSY = 503;
    private const REQUEST_TIMEOUT = 408;
    private const FIRST_SERVER_ERROR = 500;

    private function __construct() {}

    public static function from(TransportResponse $response, bool $movesMoney): RequestException
    {
        $rawBody = self::readBody($response);
        $status = $response->status;
        $outcomeUnknown = $movesMoney && self::mayHaveRun($status, $rawBody);
        return new RequestException(self::messageOf($rawBody, $status), $status, $rawBody, $outcomeUnknown);
    }

    private static function mayHaveRun(int $status, string $rawBody): bool
    {
        if ($status === self::TERMINAL_BUSY) {
            return !self::isTerminalBusy($rawBody);
        }

        return $status === self::REQUEST_TIMEOUT || $status >= self::FIRST_SERVER_ERROR;
    }

    private static function isTerminalBusy(string $rawBody): bool
    {
        $payload = self::decodeObject($rawBody);

        return ($payload['code'] ?? null) === self::TERMINAL_BUSY && \is_string($payload['message'] ?? null);
    }

    private static function messageOf(string $rawBody, int $status): string
    {
        try {
            $payload = JsonCodec::decode($rawBody);
        } catch (JsonException) {
            return $rawBody !== '' ? $rawBody : \sprintf('HTTP %d', $status);
        }
        $message = \is_array($payload) ? ($payload['message'] ?? null) : null;

        return \is_string($message) ? $message : \sprintf('HTTP %d', $status);
    }

    /**
     * @return array<mixed>
     */
    private static function decodeObject(string $rawBody): array
    {
        try {
            $payload = JsonCodec::decode($rawBody);
        } catch (JsonException) {
            return [];
        }

        return \is_array($payload) ? $payload : [];
    }

    private static function readBody(TransportResponse $response): string
    {
        try {
            return implode('', [...$response->body]);
        } catch (Throwable) {
            return '';
        }
    }
}
