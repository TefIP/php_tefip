<?php

declare(strict_types=1);

namespace TefIP\Model\Card;

use DateTimeImmutable;
use TefIP\Enum\CardAttemptOutcome;
use TefIP\Internal\JsonObject;

final readonly class CardLastAttempt
{
    public function __construct(
        public string $attemptId,
        public CardAttemptOutcome $outcome,
        public ?string $message,
        public ?DateTimeImmutable $finishedAt,
    ) {}

    public static function fromJson(JsonObject $json): self
    {
        return new self(
            attemptId: $json->string('attemptId'),
            outcome: CardAttemptOutcome::from($json->string('outcome')),
            message: $json->nullableString('message'),
            finishedAt: $json->nullableUnixTime('finishedAt'),
        );
    }
}
