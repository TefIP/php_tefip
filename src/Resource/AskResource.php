<?php

declare(strict_types=1);

namespace TefIP\Resource;

use TefIP\Internal\Call;
use TefIP\Internal\JsonObject;
use TefIP\Internal\Requester;
use TefIP\Model\Ask\Answer;
use TefIP\Model\Ask\AskRequest;
use TefIP\Transport\HttpMethod;

final readonly class AskResource
{
    public function __construct(private Requester $requester) {}

    public function post(AskRequest $request, ?float $timeout = null): Answer
    {
        $call = Call::json(HttpMethod::Post, '/ask', $request, waitsForPerson: true);

        return $this->requester->json($call, $timeout, static fn(mixed $json): Answer => Answer::fromJson(JsonObject::from($json)));
    }
}
