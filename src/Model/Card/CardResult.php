<?php

declare(strict_types=1);

namespace TefIP\Model\Card;

use TefIP\Internal\JsonObject;
use TefIP\Model\Ask\Answer;

final readonly class CardResult
{
    /**
     * @param list<Answer>|null $answers
     */
    public function __construct(
        public ?CardChargeResult $charge,
        public ?CardReversalResult $reversal,
        public ?array $answers,
        public ?bool $resolvedExternally,
    ) {}

    public static function fromJson(JsonObject $json): self
    {
        $charge = $json->nullableObject('charge');
        $reversal = $json->nullableObject('reversal');

        return new self(
            charge: $charge === null ? null : CardChargeResult::fromJson($charge),
            reversal: $reversal === null ? null : CardReversalResult::fromJson($reversal),
            answers: $json->has('answers') ? array_map(Answer::fromJson(...), $json->objects('answers')) : null,
            resolvedExternally: $json->nullableBool('resolvedExternally'),
        );
    }
}
