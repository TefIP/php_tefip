<?php

declare(strict_types=1);

namespace TefIP\Resource;

use TefIP\Internal\Call;
use TefIP\Internal\JsonObject;
use TefIP\Internal\Requester;
use TefIP\Model\Device\SuccessResponse;
use TefIP\Model\Display\DisplayImageRequest;
use TefIP\Transport\HttpMethod;

final readonly class DisplayImageResource
{
    private const PATH = '/display/image';

    public function __construct(private Requester $requester) {}

    public function post(string $image, bool $showCloseButton = true, ?float $timeout = null): SuccessResponse
    {
        $query = $showCloseButton ? [] : ['showCloseButton' => false];
        $call = new Call(HttpMethod::Post, self::PATH, $query, body: $image, contentType: 'application/octet-stream');

        return $this->send($call, $timeout);
    }

    public function postSource(DisplayImageRequest $request, ?float $timeout = null): SuccessResponse
    {
        return $this->send(Call::json(HttpMethod::Post, self::PATH, $request), $timeout);
    }

    private function send(Call $call, ?float $timeout): SuccessResponse
    {
        return $this->requester->json($call, $timeout, static fn(mixed $json): SuccessResponse => SuccessResponse::fromJson(JsonObject::from($json)));
    }
}
