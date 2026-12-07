<?php

declare(strict_types=1);

namespace TefIP\Model\Ask;

use JsonSerializable;
use stdClass;
use TefIP\Internal\JsonFields;

final readonly class AskRequest implements JsonSerializable
{
    public function __construct(
        public AskQuestion $question,
        public AskParameters $parameters = new AskParameters(),
    ) {}

    public function jsonSerialize(): stdClass
    {
        return JsonFields::present(['parameters' => $this->parameters, 'question' => $this->question]);
    }
}
