<?php

declare(strict_types=1);

namespace TefIP\Transport;

use CurlHandle;
use TefIP\Internal\CurlExchange;

final readonly class CurlTransport implements Transport
{
    public function __construct(
        private ?string $caFile = null,
        private bool $verifyTls = true,
    ) {}

    public function send(TransportRequest $request): TransportResponse
    {
        $exchange = new CurlExchange($this->handleFor($request), $request->timeout, $request->timeoutCoversBody);
        $exchange->waitForHeaders();

        return new TransportResponse($exchange->status(), $exchange->body());
    }

    private function handleFor(TransportRequest $request): CurlHandle
    {
        $handle = curl_init();
        if ($handle === false) {
            throw new TransportException('Could not create a curl handle');
        }
        curl_setopt_array($handle, $this->options($request));
        if ($request->method !== HttpMethod::Get) {
            curl_setopt($handle, \CURLOPT_POSTFIELDS, $request->body ?? '');
        }

        return $handle;
    }

    /**
     * @return array<int, mixed>
     */
    private function options(TransportRequest $request): array
    {
        $options = [
            \CURLOPT_URL => $request->url,
            \CURLOPT_CUSTOMREQUEST => $request->method->value,
            \CURLOPT_HTTPHEADER => self::headerLines($request->headers),
            \CURLOPT_HTTP_VERSION => \CURL_HTTP_VERSION_1_1,
            \CURLOPT_FOLLOWLOCATION => false,
            \CURLOPT_FORBID_REUSE => true,
            \CURLOPT_FRESH_CONNECT => true,
            \CURLOPT_TCP_KEEPALIVE => 1,
            \CURLOPT_PROTOCOLS_STR => 'http,https',
            \CURLOPT_SSL_VERIFYPEER => $this->verifyTls,
            \CURLOPT_SSL_VERIFYHOST => $this->verifyTls ? 2 : 0,
        ];
        if ($this->caFile !== null) {
            $options[\CURLOPT_CAINFO] = $this->caFile;
        }

        return $options;
    }

    /**
     * @param array<string, string> $headers
     * @return list<string>
     */
    private static function headerLines(array $headers): array
    {
        $lines = [];
        foreach ($headers as $name => $value) {
            $lines[] = $name . ': ' . $value;
        }
        $lines[] = 'Expect:';

        return $lines;
    }
}
