<?php

declare(strict_types=1);

namespace TefIP\Testing\Fixture;

final class LogFixtures
{
    public const ROW = ['id' => 1, 'level' => 'error', 'source' => 'http', 'message' => 'm', 'details' => null, 'createdAt' => 1704067200];

    public const SECOND_ROW = ['id' => 2, 'level' => 'info', 'source' => 'relay', 'message' => 'n', 'details' => 'd', 'createdAt' => 1704067201];

    public const SSE_LINE = 'data: {"id":1,"level":"error","source":"http","message":"m","details":null,"createdAt":1704067200}';

    public const SSE_CHUNKS = [
        ":     \n",
        'data: {"id":1,"level":"err',
        "or\",\"source\":\"http\",\"message\":\"m\",\"details\":null,\"createdAt\":1704067200}\r\n\n: heartbeat\n\n",
        'data: {"id":2,"level":"info","source":"relay","message":"n","details":"d","createdAt":1704067201}' . "\n",
    ];

    public const MALFORMED_SSE_CHUNKS = ["data: {\n"];

    public const ZIP_CHUNKS = ['PK', "\x03\x04zip"];

    private function __construct() {}
}
