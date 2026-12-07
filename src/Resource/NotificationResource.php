<?php

declare(strict_types=1);

namespace TefIP\Resource;

use TefIP\Internal\Call;
use TefIP\Internal\JsonObject;
use TefIP\Internal\Requester;
use TefIP\Model\Device\SuccessResponse;
use TefIP\Model\Display\NotificationRequest;
use TefIP\Transport\HttpMethod;

final readonly class NotificationResource
{
    public function __construct(private Requester $requester) {}

    public function post(NotificationRequest $notification, ?float $timeout = null): SuccessResponse
    {
        $call = Call::json(HttpMethod::Post, '/notification', $notification);

        return $this->requester->json($call, $timeout, static fn(mixed $json): SuccessResponse => SuccessResponse::fromJson(JsonObject::from($json)));
    }
}
