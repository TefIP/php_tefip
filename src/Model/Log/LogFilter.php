<?php

declare(strict_types=1);

namespace TefIP\Model\Log;

use DateTimeImmutable;
use DateTimeInterface;
use DateTimeZone;
use TefIP\Enum\LogLevel;
use TefIP\Enum\LogSource;
use TefIP\Exception\ValidationException;

final readonly class LogFilter
{
    private const DATE_FORMAT = 'Y-m-d\TH:i:s.v\Z';

    public function __construct(
        public ?LogLevel $level = null,
        public ?LogSource $source = null,
        public ?DateTimeInterface $dateFrom = null,
        public ?DateTimeInterface $dateTo = null,
        public ?int $limit = null,
    ) {
        if ($limit !== null && $limit < 1) {
            throw new ValidationException('limit must be 1 or more');
        }
    }

    /**
     * @return array<string, string|int|null>
     */
    public function toQuery(): array
    {
        return [
            'level' => $this->level?->value,
            'source' => $this->source?->value,
            'dateFrom' => self::utc($this->dateFrom),
            'dateTo' => self::utc($this->dateTo),
            'limit' => $this->limit,
        ];
    }

    private static function utc(?DateTimeInterface $date): ?string
    {
        if ($date === null) {
            return null;
        }

        return DateTimeImmutable::createFromInterface($date)->setTimezone(new DateTimeZone('UTC'))->format(self::DATE_FORMAT);
    }
}
