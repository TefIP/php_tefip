<?php

declare(strict_types=1);

namespace TefIP\Model\Card;

use TefIP\Internal\JsonObject;

final readonly class CardReversalResult
{
    public function __construct(
        public string $transactionReferenceId,
        public bool $alreadyReversed,
    ) {}

    public static function fromJson(JsonObject $json): self
    {
        return new self($json->string('transactionReferenceId'), $json->bool('alreadyReversed'));
    }
}
