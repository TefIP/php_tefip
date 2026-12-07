<?php

declare(strict_types=1);

namespace TefIP\Model\Device;

use TefIP\Internal\JsonObject;

final readonly class Info
{
    public function __construct(
        public string $appName,
        public string $version,
        public string $build,
        public string $platform,
        public string $locale,
        public string $timeZone,
        public string $mode,
        public bool $isActive,
        public bool $isBusy,
    ) {}

    public static function fromJson(JsonObject $json): self
    {
        return new self(
            appName: $json->string('appName'),
            version: $json->string('version'),
            build: $json->string('build'),
            platform: $json->string('platform'),
            locale: $json->string('locale'),
            timeZone: $json->string('timeZone'),
            mode: $json->string('mode'),
            isActive: $json->bool('isActive'),
            isBusy: $json->bool('isBusy'),
        );
    }
}
