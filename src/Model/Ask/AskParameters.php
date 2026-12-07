<?php

declare(strict_types=1);

namespace TefIP\Model\Ask;

use JsonSerializable;
use stdClass;
use TefIP\Internal\JsonFields;

final readonly class AskParameters implements JsonSerializable
{
    public function __construct(
        public ?string $buttonText = null,
        public ?bool $showCancelButton = null,
        public ?string $buttonCancelText = null,
        public ?bool $showSuccessMessage = null,
        public ?string $successMessage = null,
        public ?int $successMessageInterval = null,
        public ?bool $confirmAnswer = null,
    ) {}

    public function jsonSerialize(): stdClass
    {
        return JsonFields::present([
            'buttonText' => $this->buttonText,
            'showCancelButton' => $this->showCancelButton,
            'buttonCancelText' => $this->buttonCancelText,
            'showSuccessMessage' => $this->showSuccessMessage,
            'successMessage' => $this->successMessage,
            'successMessageInterval' => $this->successMessageInterval,
            'confirmAnswer' => $this->confirmAnswer,
        ]);
    }
}
