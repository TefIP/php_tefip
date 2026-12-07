<?php

declare(strict_types=1);

namespace TefIP\Internal;

use CurlHandle;
use CurlMultiHandle;
use Generator;
use TefIP\Transport\TransportException;

final class CurlExchange
{
    private const SELECT_SECONDS = 0.1;
    private const STATUS_LINE = '#^HTTP/\S+\s+(\d{3})#';

    private CurlMultiHandle $multi;
    private string $buffer = '';
    private int $status = 0;
    private bool $headersDone = false;
    private bool $finished = false;
    private bool $closed = false;
    private ?float $deadline;

    public function __construct(
        private readonly CurlHandle $handle,
        private readonly ?float $timeout,
        private readonly bool $timeoutCoversBody,
    ) {
        $this->deadline = $timeout === null ? null : self::now() + $timeout;
        curl_setopt($handle, \CURLOPT_HEADERFUNCTION, $this->onHeader(...));
        curl_setopt($handle, \CURLOPT_WRITEFUNCTION, $this->onBody(...));
        $this->multi = curl_multi_init();
        curl_multi_add_handle($this->multi, $handle);
    }

    public function waitForHeaders(): void
    {
        try {
            while (!$this->headersDone) {
                $this->pump();
            }
        } catch (TransportException $exception) {
            $this->close();
            throw $exception;
        }
    }

    public function status(): int
    {
        return $this->status;
    }

    /**
     * @return Generator<int, string>
     */
    public function body(): Generator
    {
        try {
            while ($this->buffer !== '' || !$this->finished) {
                if ($this->buffer === '') {
                    $this->pump();
                    continue;
                }
                $chunk = $this->buffer;
                $this->buffer = '';
                yield $chunk;
            }
        } finally {
            $this->close();
        }
    }

    private function pump(): void
    {
        $this->checkDeadline();
        $running = 0;
        do {
            $code = curl_multi_exec($this->multi, $running);
        } while ($code === \CURLM_CALL_MULTI_PERFORM);
        if ($code !== \CURLM_OK) {
            throw new TransportException(\sprintf('The request failed: %s', curl_multi_strerror($code)));
        }
        $this->readResult();
        if (!$this->finished && $this->buffer === '' && curl_multi_select($this->multi, $this->selectSeconds()) === -1) {
            usleep(1000);
        }
    }

    private function readResult(): void
    {
        $info = curl_multi_info_read($this->multi);
        if ($info === false) {
            return;
        }
        $this->finished = true;
        $result = $info['result'];
        if (\is_int($result) && $result !== \CURLE_OK) {
            throw new TransportException(\sprintf('The request failed: %s', curl_strerror($result)));
        }
        if (!$this->headersDone) {
            throw new TransportException('The connection closed before the response headers');
        }
    }

    private function checkDeadline(): void
    {
        if ($this->deadline === null || $this->timeout === null) {
            return;
        }
        $applies = $this->timeoutCoversBody || !$this->headersDone;
        if ($applies && self::now() >= $this->deadline) {
            throw TransportException::timedOut($this->timeout);
        }
    }

    private function selectSeconds(): float
    {
        $applies = $this->deadline !== null && ($this->timeoutCoversBody || !$this->headersDone);
        if (!$applies) {
            return self::SELECT_SECONDS;
        }

        return max(0.0, min(self::SELECT_SECONDS, (float) $this->deadline - self::now()));
    }

    private function onHeader(CurlHandle $handle, string $line): int
    {
        if (preg_match(self::STATUS_LINE, $line, $match) === 1) {
            $this->status = (int) $match[1];
        } elseif (trim($line) === '' && $this->status >= 200) {
            $this->headersDone = true;
        }

        return \strlen($line);
    }

    private function onBody(CurlHandle $handle, string $chunk): int
    {
        $this->headersDone = true;
        $this->buffer .= $chunk;

        return \strlen($chunk);
    }

    private function close(): void
    {
        if ($this->closed) {
            return;
        }
        $this->closed = true;
        curl_multi_remove_handle($this->multi, $this->handle);
    }

    private static function now(): float
    {
        return hrtime(true) / 1e9;
    }
}
