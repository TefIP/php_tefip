<?php

declare(strict_types=1);

namespace TefIP\Resource;

use TefIP\Internal\Call;
use TefIP\Internal\JsonObject;
use TefIP\Internal\PathSegment;
use TefIP\Internal\Requester;
use TefIP\Model\Card\Card;
use TefIP\Model\Card\CardRequest;
use TefIP\Transport\HttpMethod;

final readonly class CardResource
{
    public function __construct(private Requester $requester) {}

    public function post(CardRequest $request, ?float $timeout = null): Card
    {
        return $this->send(Call::json(HttpMethod::Post, '/card', $request), $timeout);
    }

    public function get(string $referenceId, ?float $timeout = null): Card
    {
        return $this->send(new Call(HttpMethod::Get, self::pathOf($referenceId)), $timeout);
    }

    public function delete(string $referenceId, ?float $timeout = null): Card
    {
        return $this->send(new Call(HttpMethod::Delete, self::pathOf($referenceId)), $timeout);
    }

    public function complete(string $referenceId, ?float $timeout = null): Card
    {
        return $this->send(new Call(HttpMethod::Post, self::pathOf($referenceId) . '/complete'), $timeout);
    }

    private function send(Call $call, ?float $timeout): Card
    {
        return $this->requester->json($call, $timeout, static fn(mixed $json): Card => Card::fromJson(JsonObject::from($json)));
    }

    private static function pathOf(string $referenceId): string
    {
        return '/card/' . PathSegment::encoded($referenceId, 'referenceId');
    }
}
