<?php

declare(strict_types=1);

namespace TefIP\Model\Ask;

use JsonSerializable;
use stdClass;
use TefIP\Internal\JsonFields;

final readonly class AskFormRequest implements JsonSerializable
{
    /**
     * @param list<AskQuestion> $questions
     */
    public function __construct(
        public array $questions,
        public AskParameters $parameters = new AskParameters(),
    ) {}

    public function jsonSerialize(): stdClass
    {
        return JsonFields::present(['parameters' => $this->parameters, 'questions' => $this->questions]);
    }
}
