<?php

declare(strict_types=1);

namespace TefIP\Model\Display;

use JsonSerializable;
use stdClass;
use TefIP\Internal\JsonFields;

final readonly class NotificationRequest implements JsonSerializable
{
    public function __construct(
        public string $title,
        public string $message,
    ) {}

    public function jsonSerialize(): stdClass
    {
        return JsonFields::present(['title' => $this->title, 'message' => $this->message]);
    }
}
