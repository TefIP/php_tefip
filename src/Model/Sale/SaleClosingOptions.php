<?php

declare(strict_types=1);

namespace TefIP\Model\Sale;

use JsonSerializable;
use stdClass;
use TefIP\Internal\JsonFields;

final readonly class SaleClosingOptions implements JsonSerializable
{
    public function __construct(
        public ?string $message = null,
        public ?bool $showMessage = null,
        public ?bool $showCloseButton = null,
        public ?bool $showResultScreen = null,
        public ?string $buttonCloseText = null,
        public ?int $messageInterval = null,
    ) {}

    public function jsonSerialize(): stdClass
    {
        return JsonFields::present([
            'message' => $this->message,
            'showMessage' => $this->showMessage,
            'showCloseButton' => $this->showCloseButton,
            'showResultScreen' => $this->showResultScreen,
            'buttonCloseText' => $this->buttonCloseText,
            'messageInterval' => $this->messageInterval,
        ]);
    }
}
