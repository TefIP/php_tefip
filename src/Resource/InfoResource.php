<?php

declare(strict_types=1);

namespace TefIP\Resource;

use TefIP\Internal\Call;
use TefIP\Internal\JsonObject;
use TefIP\Internal\Requester;
use TefIP\Model\Device\Info;
use TefIP\Transport\HttpMethod;

final readonly class InfoResource
{
    public function __construct(private Requester $requester) {}

    public function get(?float $timeout = null): Info
    {
        $call = new Call(HttpMethod::Get, '/info');

        return $this->requester->json($call, $timeout, static fn(mixed $json): Info => Info::fromJson(JsonObject::from($json)));
    }
}
