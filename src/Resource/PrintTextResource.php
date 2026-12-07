<?php

declare(strict_types=1);

namespace TefIP\Resource;

use TefIP\Internal\Call;
use TefIP\Internal\JsonObject;
use TefIP\Internal\PrintContent;
use TefIP\Internal\Requester;
use TefIP\Model\Device\SuccessResponse;
use TefIP\Transport\HttpMethod;

final readonly class PrintTextResource
{
    public function __construct(private Requester $requester) {}

    /**
     * @param list<array<string, mixed>> $content
     */
    public function post(array $content, ?float $timeout = null): SuccessResponse
    {
        $call = Call::json(HttpMethod::Post, '/print/text', PrintContent::toJson($content));

        return $this->requester->json($call, $timeout, static fn(mixed $json): SuccessResponse => SuccessResponse::fromJson(JsonObject::from($json)));
    }
}
