<?php

declare(strict_types=1);

namespace TefIP\Model\Ask;

use JsonSerializable;
use stdClass;
use TefIP\Enum\QuestionType;
use TefIP\Internal\JsonFields;

final readonly class AskQuestion implements JsonSerializable
{
    /**
     * @param list<AskOption>|null $options
     */
    public function __construct(
        public ?int $id = null,
        public ?string $question = null,
        public ?QuestionType $type = null,
        public ?bool $required = null,
        public ?int $minLength = null,
        public ?int $maxLength = null,
        public ?string $defaultValue = null,
        public ?string $mask = null,
        public ?string $regex = null,
        public ?string $errorMessage = null,
        public ?array $options = null,
    ) {}

    public function jsonSerialize(): stdClass
    {
        return JsonFields::present([
            'id' => $this->id,
            'question' => $this->question,
            'type' => $this->type?->value,
            'required' => $this->required,
            'minLength' => $this->minLength,
            'maxLength' => $this->maxLength,
            'defaultValue' => $this->defaultValue,
            'mask' => $this->mask,
            'regex' => $this->regex,
            'errorMessage' => $this->errorMessage,
            'options' => $this->options,
        ]);
    }
}
