<?php

declare(strict_types=1);

namespace TefIP\Resource;

use TefIP\Internal\Call;
use TefIP\Internal\JsonObject;
use TefIP\Internal\Requester;
use TefIP\Model\Device\SuccessResponse;
use TefIP\Model\Sale\SaleClosingOptions;
use TefIP\Transport\HttpMethod;

final readonly class SaleClosingResource
{
    public function __construct(
        private Requester $requester,
        private string $path,
    ) {}

    public function post(?SaleClosingOptions $options = null, ?float $timeout = null): SuccessResponse
    {
        $call = Call::json(HttpMethod::Post, $this->path, $options);

        return $this->requester->json($call, $timeout, static fn(mixed $json): SuccessResponse => SuccessResponse::fromJson(JsonObject::from($json)));
    }
}
