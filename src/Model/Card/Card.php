<?php

declare(strict_types=1);

namespace TefIP\Model\Card;

use DateTimeImmutable;
use TefIP\Enum\CardStatus;
use TefIP\Enum\CardType;
use TefIP\Internal\JsonObject;

final readonly class Card
{
    public function __construct(
        public string $id,
        public string $referenceId,
        public CardType $type,
        public CardStatus $status,
        public ?string $description,
        public ?float $amount,
        public DateTimeImmutable $createdAt,
        public DateTimeImmutable $updatedAt,
        public ?CardLastAttempt $lastAttempt,
        public ?CardResult $result,
    ) {}

    public static function fromJson(JsonObject $json): self
    {
        $lastAttempt = $json->nullableObject('lastAttempt');
        $result = $json->nullableObject('result');

        return new self(
            id: $json->string('id'),
            referenceId: $json->string('referenceId'),
            type: CardType::from($json->string('type')),
            status: CardStatus::from($json->string('status')),
            description: $json->nullableString('description'),
            amount: $json->nullableFloat('amount'),
            createdAt: $json->unixTime('createdAt'),
            updatedAt: $json->unixTime('updatedAt'),
            lastAttempt: $lastAttempt === null ? null : CardLastAttempt::fromJson($lastAttempt),
            result: $result === null ? null : CardResult::fromJson($result),
        );
    }
}
