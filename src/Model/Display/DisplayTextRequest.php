<?php

declare(strict_types=1);

namespace TefIP\Model\Display;

use JsonSerializable;
use stdClass;
use TefIP\Internal\JsonFields;
use TefIP\Internal\PrintContent;

final readonly class DisplayTextRequest implements JsonSerializable
{
    /**
     * @param list<array<string, mixed>> $content
     */
    public function __construct(
        public array $content,
        public ?string $backgroundColor = null,
        public ?bool $showCloseButton = null,
    ) {}

    public function jsonSerialize(): stdClass
    {
        return JsonFields::present([
            'content' => PrintContent::toJson($this->content),
            'backgroundColor' => $this->backgroundColor,
            'showCloseButton' => $this->showCloseButton,
        ]);
    }
}
