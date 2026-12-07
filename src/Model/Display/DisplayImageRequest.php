<?php

declare(strict_types=1);

namespace TefIP\Model\Display;

use JsonSerializable;
use stdClass;
use TefIP\Internal\JsonFields;

final readonly class DisplayImageRequest implements JsonSerializable
{
    public function __construct(
        public string $image,
        public ?bool $showCloseButton = null,
    ) {}

    public function jsonSerialize(): stdClass
    {
        return JsonFields::present(['image' => $this->image, 'showCloseButton' => $this->showCloseButton]);
    }
}
