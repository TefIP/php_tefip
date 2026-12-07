<?php

declare(strict_types=1);

namespace TefIP\Internal;

use DateTimeImmutable;
use JsonException;
use UnexpectedValueException;

final readonly class JsonObject
{
    /**
     * @param array<string, mixed> $fields
     */
    private function __construct(private array $fields) {}

    public static function from(mixed $value, string $name = 'response'): self
    {
        if (!\is_array($value) || ($value !== [] && array_is_list($value))) {
            throw new UnexpectedValueException(\sprintf('%s must be a JSON object', $name));
        }

        /** @var array<string, mixed> $value */
        return new self($value);
    }

    /**
     * @return list<self>
     */
    public static function listFrom(mixed $value, string $name = 'response'): array
    {
        if (!\is_array($value) || !array_is_list($value)) {
            throw new UnexpectedValueException(\sprintf('%s must be a JSON array', $name));
        }

        return array_map(static fn(mixed $item): self => self::from($item, $name . '[]'), $value);
    }

    public function has(string $key): bool
    {
        return \array_key_exists($key, $this->fields) && $this->fields[$key] !== null;
    }

    public function string(string $key): string
    {
        return $this->nullableString($key) ?? throw $this->missing($key, 'a string');
    }

    public function nullableString(string $key): ?string
    {
        $value = $this->fields[$key] ?? null;
        if ($value === null || \is_string($value)) {
            return $value;
        }

        throw $this->missing($key, 'a string');
    }

    public function int(string $key): int
    {
        $value = $this->fields[$key] ?? null;
        if (\is_int($value)) {
            return $value;
        }

        throw $this->missing($key, 'an integer');
    }

    public function float(string $key): float
    {
        return $this->nullableFloat($key) ?? throw $this->missing($key, 'a number');
    }

    public function nullableFloat(string $key): ?float
    {
        $value = $this->fields[$key] ?? null;
        if ($value === null || \is_int($value) || \is_float($value)) {
            return $value === null ? null : (float) $value;
        }

        throw $this->missing($key, 'a number');
    }

    public function bool(string $key): bool
    {
        $value = $this->fields[$key] ?? null;
        if (\is_bool($value)) {
            return $value;
        }

        throw $this->missing($key, 'a boolean');
    }

    public function nullableBool(string $key): ?bool
    {
        return $this->has($key) ? $this->bool($key) : null;
    }

    public function object(string $key): self
    {
        return self::from($this->fields[$key] ?? null, $key);
    }

    public function nullableObject(string $key): ?self
    {
        return $this->has($key) ? $this->object($key) : null;
    }

    /**
     * @return list<self>
     */
    public function objects(string $key): array
    {
        return self::listFrom($this->fields[$key] ?? null, $key);
    }

    /**
     * @return list<string>
     */
    public function strings(string $key): array
    {
        $value = $this->fields[$key] ?? null;
        if (\is_array($value) && array_is_list($value) && array_filter($value, 'is_string') === $value) {
            return $value;
        }

        throw $this->missing($key, 'a list of strings');
    }

    public function nullableUnixTime(string $key): ?DateTimeImmutable
    {
        if (!$this->has($key)) {
            return null;
        }

        return new DateTimeImmutable('@' . $this->int($key));
    }

    public function unixTime(string $key): DateTimeImmutable
    {
        return $this->nullableUnixTime($key) ?? throw $this->missing($key, 'a Unix time in seconds');
    }

    /**
     * @return array<string, mixed>|null
     */
    public function nullableDetails(string $key): ?array
    {
        $value = $this->fields[$key] ?? null;
        if ($value === null || $value === 'null') {
            return null;
        }
        if (\is_string($value)) {
            $value = $this->decodeDetails($key, $value);
        }

        return self::from($value, $key)->fields;
    }

    private function decodeDetails(string $key, string $json): mixed
    {
        try {
            return JsonCodec::decode($json);
        } catch (JsonException $exception) {
            throw new UnexpectedValueException(\sprintf('%s must be a JSON object', $key), 0, $exception);
        }
    }

    private function missing(string $key, string $shape): UnexpectedValueException
    {
        return new UnexpectedValueException(\sprintf('%s must be %s', $key, $shape));
    }
}
