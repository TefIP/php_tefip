<?php

declare(strict_types=1);

namespace TefIP\Resource;

use TefIP\Internal\Call;
use TefIP\Internal\JsonObject;
use TefIP\Internal\Requester;
use TefIP\Model\Device\SuccessResponse;
use TefIP\Transport\HttpMethod;

final readonly class RawResource
{
    public function __construct(
        private Requester $requester,
        private string $path,
        private string $contentType,
    ) {}

    public function post(string $content, ?float $timeout = null): SuccessResponse
    {
        $call = new Call(HttpMethod::Post, $this->path, body: $content, contentType: $this->contentType);

        return $this->requester->json($call, $timeout, static fn(mixed $json): SuccessResponse => SuccessResponse::fromJson(JsonObject::from($json)));
    }
}
