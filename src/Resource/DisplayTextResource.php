<?php

declare(strict_types=1);

namespace TefIP\Resource;

use TefIP\Internal\Call;
use TefIP\Internal\JsonObject;
use TefIP\Internal\Requester;
use TefIP\Model\Device\SuccessResponse;
use TefIP\Model\Display\DisplayTextRequest;
use TefIP\Transport\HttpMethod;

final readonly class DisplayTextResource
{
    public function __construct(private Requester $requester) {}

    public function post(DisplayTextRequest $text, ?float $timeout = null): SuccessResponse
    {
        $call = Call::json(HttpMethod::Post, '/display/text', $text);

        return $this->requester->json($call, $timeout, static fn(mixed $json): SuccessResponse => SuccessResponse::fromJson(JsonObject::from($json)));
    }
}
