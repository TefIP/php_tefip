<?php

declare(strict_types=1);

namespace TefIP\Resource;

use TefIP\Internal\Call;
use TefIP\Internal\JsonObject;
use TefIP\Internal\Requester;
use TefIP\Model\Device\Status;
use TefIP\Transport\HttpMethod;

final readonly class StatusResource
{
    public function __construct(private Requester $requester) {}

    public function get(?float $timeout = null): Status
    {
        $call = new Call(HttpMethod::Get, '/status');

        return $this->requester->json($call, $timeout, static fn(mixed $json): Status => Status::fromJson(JsonObject::from($json)));
    }
}
