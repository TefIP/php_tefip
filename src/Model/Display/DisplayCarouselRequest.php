<?php

declare(strict_types=1);

namespace TefIP\Model\Display;

use JsonSerializable;
use stdClass;
use TefIP\Enum\CarouselTransition;
use TefIP\Internal\JsonFields;

final readonly class DisplayCarouselRequest implements JsonSerializable
{
    /**
     * @param list<string> $images
     */
    public function __construct(
        public array $images,
        public ?int $intervalMs = null,
        public ?CarouselTransition $transition = null,
        public ?string $backgroundColor = null,
        public ?bool $showCloseButton = null,
    ) {}

    public function jsonSerialize(): stdClass
    {
        return JsonFields::present([
            'images' => $this->images,
            'intervalMs' => $this->intervalMs,
            'transition' => $this->transition?->value,
            'backgroundColor' => $this->backgroundColor,
            'showCloseButton' => $this->showCloseButton,
        ]);
    }
}
