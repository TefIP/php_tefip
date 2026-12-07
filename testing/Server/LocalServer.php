<?php

declare(strict_types=1);

namespace TefIP\Testing\Server;

use RuntimeException;

final class LocalServer
{
    private const HOST = '127.0.0.1';
    private const START_ATTEMPTS = 100;

    /**
     * @param resource $process
     */
    private function __construct(
        private $process,
        public readonly string $url,
    ) {}

    public static function start(string $router): self
    {
        $port = self::freePort();
        $command = [\PHP_BINARY, '-S', self::HOST . ':' . $port, $router];
        $process = proc_open($command, [['pipe', 'r'], ['file', self::nullDevice(), 'w'], ['file', self::nullDevice(), 'w']], $pipes);
        if (!\is_resource($process)) {
            throw new RuntimeException('Could not start the PHP built-in server');
        }
        self::waitUntilListening($port);

        return new self($process, \sprintf('http://%s:%d', self::HOST, $port));
    }

    public static function freePort(): int
    {
        $socket = stream_socket_server('tcp://' . self::HOST . ':0', $errorCode, $errorMessage);
        if ($socket === false) {
            throw new RuntimeException('Could not reserve a loopback port: ' . $errorMessage);
        }
        $name = (string) stream_socket_get_name($socket, false);
        fclose($socket);

        return (int) substr($name, (int) strrpos($name, ':') + 1);
    }

    public function stop(): void
    {
        proc_terminate($this->process);
        proc_close($this->process);
    }

    private static function waitUntilListening(int $port): void
    {
        $probe = curl_init(\sprintf('http://%s:%d/target', self::HOST, $port));
        curl_setopt_array($probe, [\CURLOPT_RETURNTRANSFER => true, \CURLOPT_TIMEOUT_MS => 500, \CURLOPT_FORBID_REUSE => true]);
        for ($attempt = 0; $attempt < self::START_ATTEMPTS; $attempt++) {
            if (curl_exec($probe) !== false) {
                return;
            }
            usleep(50000);
        }

        throw new RuntimeException('The PHP built-in server did not start');
    }

    private static function nullDevice(): string
    {
        return \PHP_OS_FAMILY === 'Windows' ? 'NUL' : '/dev/null';
    }
}
