<?php

declare(strict_types=1);

namespace TefIP\Resource;

use TefIP\Internal\Call;
use TefIP\Internal\CallerName;
use TefIP\Internal\JsonObject;
use TefIP\Internal\PathSegment;
use TefIP\Internal\Requester;
use TefIP\Model\Transaction\TransactionResponse;
use TefIP\Transport\HttpMethod;

final readonly class ReversalResource
{
    public function __construct(private Requester $requester) {}

    public function post(string $referenceId, ?string $callerName = null, ?float $timeout = null): TransactionResponse
    {
        $path = '/transaction/' . PathSegment::plain($referenceId, 'referenceId') . '/reversal';
        $call = new Call(HttpMethod::Post, $path, headers: CallerName::header($callerName), movesMoney: true);

        return $this->requester->json($call, $timeout, static fn(mixed $json): TransactionResponse => TransactionResponse::fromJson(JsonObject::from($json)));
    }
}
