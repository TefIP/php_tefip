<?php

declare(strict_types=1);

namespace TefIP\Testing\Contract;

use Opis\JsonSchema\Errors\ErrorFormatter;
use Opis\JsonSchema\Validator;
use RuntimeException;
use stdClass;
use Symfony\Component\Yaml\Yaml;

final class OpenApiSpec
{
    private const SCHEMA_BASE = 'https://contract.tefip.test/schemas/';
    private const COMPONENT_REF = '#/components/schemas/';
    private const COMPONENT_NAME = '~^#/components/schemas/[^/]+\z~';
    private const METHODS = ['get', 'post', 'put', 'patch', 'delete'];

    private readonly Validator $validator;

    /**
     * @param array<string, mixed> $document
     */
    private function __construct(private readonly array $document)
    {
        $this->validator = new Validator();
        foreach ($this->componentSchemas() as $name => $schema) {
            $this->validator->resolver()?->registerRaw($this->toJsonSchema($schema), self::SCHEMA_BASE . $name);
        }
    }

    public static function load(): self
    {
        $document = Yaml::parseFile(\dirname(__DIR__, 2) . '/tests/Contract/openapi.bundle.yaml');
        if (!\is_array($document)) {
            throw new RuntimeException('The OpenAPI copy is not a YAML mapping');
        }

        /** @var array<string, mixed> $document */
        return new self($document);
    }

    /**
     * @return list<string>
     */
    public function operations(): array
    {
        $operations = [];
        foreach ($this->paths() as $template => $item) {
            foreach (array_intersect(self::METHODS, array_keys($item)) as $method) {
                $operations[] = strtoupper($method) . ' ' . $template;
            }
        }
        sort($operations);

        return $operations;
    }

    public function operationFor(string $method, string $path): string
    {
        $matches = [];
        foreach ($this->paths() as $template => $item) {
            if (\array_key_exists(strtolower($method), $item) && self::matchesTemplate($template, $path)) {
                $matches[$template] = substr_count($template, '{');
            }
        }
        if ($matches === []) {
            throw new RuntimeException(\sprintf('No operation in the spec for %s %s', $method, $path));
        }
        asort($matches);

        return strtoupper($method) . ' ' . array_key_first($matches);
    }

    /**
     * @return list<string>
     */
    public function requestContentTypes(string $operation): array
    {
        return array_keys($this->arrayAt($this->operation($operation), 'requestBody', 'content'));
    }

    /**
     * @return list<string>
     */
    public function queryParameters(string $operation): array
    {
        $names = [];
        foreach ($this->listAt($this->operation($operation), 'parameters') as $parameter) {
            if (\is_array($parameter) && ($parameter['in'] ?? null) === 'query' && \is_string($parameter['name'] ?? null)) {
                $names[] = $parameter['name'];
            }
        }

        return $names;
    }

    public function headerPattern(string $operation, string $name): ?string
    {
        foreach ($this->listAt($this->operation($operation), 'parameters') as $parameter) {
            if (!\is_array($parameter) || ($parameter['in'] ?? null) !== 'header' || ($parameter['name'] ?? null) !== $name) {
                continue;
            }
            $schema = \is_array($parameter['schema'] ?? null) ? $parameter['schema'] : [];

            return \is_string($schema['pattern'] ?? null) ? $schema['pattern'] : null;
        }

        return null;
    }

    public function requestErrors(string $operation, string $json): ?string
    {
        $schema = $this->arrayAt($this->operation($operation), 'requestBody', 'content', 'application/json', 'schema');

        return $this->errors($schema, $json);
    }

    public function responseErrors(string $operation, int $status, string $json): ?string
    {
        $schema = $this->arrayAt($this->operation($operation), 'responses', (string) $status, 'content', 'application/json', 'schema');

        return $this->errors($schema, $json);
    }

    public function schemaErrors(string $component, string $json): ?string
    {
        return $this->errors(['$ref' => self::COMPONENT_REF . $component], $json);
    }

    /**
     * @param array<mixed> $schema
     */
    private function errors(array $schema, string $json): ?string
    {
        $result = $this->validator->validate(json_decode($json, false, 512, \JSON_THROW_ON_ERROR), $this->toJsonSchema($schema));
        $error = $result->error();

        return $error === null ? null : json_encode((new ErrorFormatter())->format($error), \JSON_THROW_ON_ERROR | \JSON_UNESCAPED_SLASHES);
    }

    private static function matchesTemplate(string $template, string $path): bool
    {
        $pattern = preg_replace('/\\\\\{[^}]+\\\\\}/', '[^/]+', preg_quote($template, '#'));

        return preg_match('#^' . $pattern . '\z#', $path) === 1;
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    private function paths(): array
    {
        /** @var array<string, array<string, mixed>> */
        return $this->arrayAt($this->document, 'paths');
    }

    /**
     * @return array<string, mixed>
     */
    private function componentSchemas(): array
    {
        /** @var array<string, mixed> */
        return $this->arrayAt($this->document, 'components', 'schemas');
    }

    /**
     * @return array<mixed>
     */
    private function operation(string $operation): array
    {
        [$method, $template] = explode(' ', $operation, 2);

        return $this->arrayAt($this->paths(), $template, strtolower($method));
    }

    /**
     * @param array<mixed> $node
     * @return array<mixed>
     */
    private function arrayAt(array $node, string ...$keys): array
    {
        foreach ($keys as $key) {
            $next = $node[$key] ?? null;
            if (!\is_array($next)) {
                throw new RuntimeException(\sprintf('The spec has no "%s"', implode('.', $keys)));
            }
            $node = $next;
        }

        return $node;
    }

    /**
     * @param array<mixed> $node
     * @return list<mixed>
     */
    private function listAt(array $node, string $key): array
    {
        $value = $node[$key] ?? [];

        return \is_array($value) ? array_values($value) : [];
    }

    /**
     * @return array<mixed>
     */
    private function pointer(string $ref): array
    {
        $segments = array_map(
            static fn(string $segment): string => str_replace(['~1', '~0'], ['/', '~'], rawurldecode($segment)),
            explode('/', substr($ref, 2)),
        );

        return $this->arrayAt($this->document, ...$segments);
    }

    private function toJsonSchema(mixed $schema): object
    {
        $converted = json_decode(json_encode($this->convert($schema), \JSON_THROW_ON_ERROR), false, 512, \JSON_THROW_ON_ERROR);
        if (!\is_object($converted)) {
            throw new RuntimeException('A schema in the spec is not a JSON object');
        }

        return $converted;
    }

    private function convert(mixed $schema): mixed
    {
        if (!\is_array($schema)) {
            return $schema;
        }
        if ($schema === []) {
            return new stdClass();
        }
        unset($schema['discriminator'], $schema['example'], $schema['format']);
        if (\is_string($schema['$ref'] ?? null) && preg_match(self::COMPONENT_NAME, $schema['$ref']) !== 1) {
            return $this->convert($this->pointer($schema['$ref']));
        }
        if (\is_string($schema['$ref'] ?? null)) {
            $schema['$ref'] = str_replace(self::COMPONENT_REF, self::SCHEMA_BASE, $schema['$ref']);
        }
        foreach (['items', 'additionalProperties', 'not'] as $key) {
            if (\is_array($schema[$key] ?? null)) {
                $schema[$key] = $this->convert($schema[$key]);
            }
        }
        if (\is_array($schema['properties'] ?? null)) {
            $schema['properties'] = (object) array_map($this->convert(...), $schema['properties']);
        }
        foreach (['allOf', 'anyOf', 'oneOf'] as $key) {
            if (\is_array($schema[$key] ?? null)) {
                $schema[$key] = array_map($this->convert(...), $schema[$key]);
            }
        }

        return ($schema['nullable'] ?? false) === true ? self::nullable($schema) : self::withoutNullable($schema);
    }

    /**
     * @param array<mixed> $schema
     * @return array<mixed>
     */
    private static function withoutNullable(array $schema): array
    {
        unset($schema['nullable']);

        return $schema;
    }

    /**
     * @param array<mixed> $schema
     * @return array<mixed>
     */
    private static function nullable(array $schema): array
    {
        unset($schema['nullable']);
        if (\is_string($schema['type'] ?? null)) {
            $schema['type'] = [$schema['type'], 'null'];
            if (\is_array($schema['enum'] ?? null)) {
                $schema['enum'][] = null;
            }

            return $schema;
        }

        return ['anyOf' => [$schema, ['type' => 'null']]];
    }
}
