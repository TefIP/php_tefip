<?php

declare(strict_types=1);

namespace TefIP\Resource;

use TefIP\Internal\Call;
use TefIP\Internal\CallerName;
use TefIP\Internal\JsonObject;
use TefIP\Internal\PathSegment;
use TefIP\Internal\Requester;
use TefIP\Model\Transaction\Transaction;
use TefIP\Model\Transaction\TransactionRequest;
use TefIP\Model\Transaction\TransactionResponse;
use TefIP\Transport\HttpMethod;

final readonly class TransactionResource
{
    public function __construct(private Requester $requester) {}

    public function post(TransactionRequest $request, ?string $callerName = null, ?float $timeout = null): TransactionResponse
    {
        $call = Call::json(HttpMethod::Post, '/transaction', $request, CallerName::header($callerName), movesMoney: true);

        return $this->requester->json($call, $timeout, static fn(mixed $json): TransactionResponse => TransactionResponse::fromJson(JsonObject::from($json)));
    }

    public function get(string $referenceId, ?float $timeout = null): Transaction
    {
        $call = new Call(HttpMethod::Get, '/transaction/' . PathSegment::plain($referenceId, 'referenceId'));

        return $this->requester->json($call, $timeout, static fn(mixed $json): Transaction => Transaction::fromJson(JsonObject::from($json)));
    }

    /**
     * @return list<Transaction>
     */
    public function getAll(?float $timeout = null): array
    {
        $call = new Call(HttpMethod::Get, '/transaction');

        return $this->requester->json($call, $timeout, static fn(mixed $json): array => array_map(Transaction::fromJson(...), JsonObject::listFrom($json)));
    }
}
