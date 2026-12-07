<?php

declare(strict_types=1);

namespace TefIP\Resource;

use TefIP\Internal\Call;
use TefIP\Internal\JsonObject;
use TefIP\Internal\Requester;
use TefIP\Model\Ask\Answer;
use TefIP\Model\Ask\AskFormRequest;
use TefIP\Transport\HttpMethod;

final readonly class AskFormResource
{
    public function __construct(private Requester $requester) {}

    /**
     * @return list<Answer>
     */
    public function post(AskFormRequest $form, ?float $timeout = null): array
    {
        $call = Call::json(HttpMethod::Post, '/ask/form', $form, waitsForPerson: true);

        return $this->requester->json($call, $timeout, static fn(mixed $json): array => array_map(Answer::fromJson(...), JsonObject::listFrom($json)));
    }
}
