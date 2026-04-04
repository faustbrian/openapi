<?php declare(strict_types=1);

namespace Cline\OpenApi\Builders;

use Cline\OpenApi\Support\Reference;

use function array_map;
use function array_replace_recursive;
use function array_values;
use function is_array;
use function is_bool;
use function is_string;

final class SchemaBuilder
{
    /** @var array<string, mixed> */
    private array $schema = [];

    public static function make(): self
    {
        return new self();
    }

    /**
     * @return array<string, mixed>
     */
    public static function normalizeNode(self|Reference $node): array
    {
        return $node instanceof self ? $node->toArray() : $node->toArray();
    }

    public function description(string $description): self
    {
        $this->schema['description'] = $description;

        return $this;
    }

    public function title(string $title): self
    {
        $this->schema['title'] = $title;

        return $this;
    }

    public function object(): self
    {
        $this->schema['type'] = 'object';

        return $this;
    }

    public function string(): self
    {
        $this->schema['type'] = 'string';

        return $this;
    }

    public function integer(): self
    {
        $this->schema['type'] = 'integer';

        return $this;
    }

    public function boolean(): self
    {
        $this->schema['type'] = 'boolean';

        return $this;
    }

    public function null(): self
    {
        $this->schema['type'] = 'null';

        return $this;
    }

    public function number(): self
    {
        $this->schema['type'] = 'number';

        return $this;
    }

    public function format(string $format): self
    {
        $this->schema['format'] = $format;

        return $this;
    }

    public function const(mixed $value): self
    {
        $this->schema['const'] = $value;

        return $this;
    }

    public function default(mixed $value): self
    {
        $this->schema['default'] = $value;

        return $this;
    }

    public function deprecated(bool $deprecated = true): self
    {
        $this->schema['deprecated'] = $deprecated;

        return $this;
    }

    public function readOnly(bool $readOnly = true): self
    {
        $this->schema['readOnly'] = $readOnly;

        return $this;
    }

    public function writeOnly(bool $writeOnly = true): self
    {
        $this->schema['writeOnly'] = $writeOnly;

        return $this;
    }

    public function nullable(bool $nullable = true): self
    {
        if (!$nullable) {
            return $this;
        }

        $type = $this->schema['type'] ?? null;

        if (is_string($type)) {
            $this->schema['type'] = [$type, 'null'];
        }

        return $this;
    }

    public function enum(mixed ...$values): self
    {
        $this->schema['enum'] = $values;

        return $this;
    }

    public function allOf(self|Reference ...$schemas): self
    {
        $this->schema['allOf'] = array_map(self::normalizeNode(...), $schemas);

        return $this;
    }

    public function anyOf(self|Reference ...$schemas): self
    {
        $this->schema['anyOf'] = array_map(self::normalizeNode(...), $schemas);

        return $this;
    }

    public function oneOf(self|Reference ...$schemas): self
    {
        $this->schema['oneOf'] = array_map(self::normalizeNode(...), $schemas);

        return $this;
    }

    public function not(self|Reference $schema): self
    {
        $this->schema['not'] = self::normalizeNode($schema);

        return $this;
    }

    public function discriminator(string $propertyName): self
    {
        $this->schema['discriminator'] = ['propertyName' => $propertyName];

        return $this;
    }

    public function discriminatorObject(DiscriminatorBuilder $discriminator): self
    {
        $this->schema['discriminator'] = $discriminator->toArray();

        return $this;
    }

    public function minimum(int|float $minimum): self
    {
        $this->schema['minimum'] = $minimum;

        return $this;
    }

    public function maximum(int|float $maximum): self
    {
        $this->schema['maximum'] = $maximum;

        return $this;
    }

    public function exclusiveMinimum(int|float $minimum): self
    {
        $this->schema['exclusiveMinimum'] = $minimum;

        return $this;
    }

    public function exclusiveMaximum(int|float $maximum): self
    {
        $this->schema['exclusiveMaximum'] = $maximum;

        return $this;
    }

    public function multipleOf(int|float $multipleOf): self
    {
        $this->schema['multipleOf'] = $multipleOf;

        return $this;
    }

    public function minLength(int $minLength): self
    {
        $this->schema['minLength'] = $minLength;

        return $this;
    }

    public function maxLength(int $maxLength): self
    {
        $this->schema['maxLength'] = $maxLength;

        return $this;
    }

    public function pattern(string $pattern): self
    {
        $this->schema['pattern'] = $pattern;

        return $this;
    }

    public function arrayOf(self|Reference $items): self
    {
        $this->schema['type'] = 'array';
        $this->schema['items'] = self::normalizeNode($items);

        return $this;
    }

    public function items(self|Reference $items): self
    {
        $this->schema['items'] = self::normalizeNode($items);

        return $this;
    }

    public function prefixItems(self|Reference ...$items): self
    {
        $this->schema['prefixItems'] = array_map(self::normalizeNode(...), $items);

        return $this;
    }

    public function contains(self|Reference $schema): self
    {
        $this->schema['contains'] = self::normalizeNode($schema);

        return $this;
    }

    public function minItems(int $minItems): self
    {
        $this->schema['minItems'] = $minItems;

        return $this;
    }

    public function minContains(int $minContains): self
    {
        $this->schema['minContains'] = $minContains;

        return $this;
    }

    public function maxContains(int $maxContains): self
    {
        $this->schema['maxContains'] = $maxContains;

        return $this;
    }

    public function maxItems(int $maxItems): self
    {
        $this->schema['maxItems'] = $maxItems;

        return $this;
    }

    public function uniqueItems(bool $uniqueItems = true): self
    {
        $this->schema['uniqueItems'] = $uniqueItems;

        return $this;
    }

    public function required(string ...$properties): self
    {
        $this->schema['required'] = array_values($properties);

        return $this;
    }

    public function minProperties(int $minProperties): self
    {
        $this->schema['minProperties'] = $minProperties;

        return $this;
    }

    public function maxProperties(int $maxProperties): self
    {
        $this->schema['maxProperties'] = $maxProperties;

        return $this;
    }

    public function property(string $name, self|Reference $schema): self
    {
        $properties = $this->schema['properties'] ?? [];

        if (!is_array($properties)) {
            $properties = [];
        }

        $properties[$name] = self::normalizeNode($schema);
        $this->schema['properties'] = $properties;

        return $this;
    }

    public function additionalProperties(bool|self|Reference $additionalProperties): self
    {
        if (is_bool($additionalProperties)) {
            $this->schema['additionalProperties'] = $additionalProperties;

            return $this;
        }

        $this->schema['additionalProperties'] = self::normalizeNode($additionalProperties);

        return $this;
    }

    public function unevaluatedProperties(bool|self|Reference $unevaluatedProperties): self
    {
        if (is_bool($unevaluatedProperties)) {
            $this->schema['unevaluatedProperties'] = $unevaluatedProperties;

            return $this;
        }

        $this->schema['unevaluatedProperties'] = self::normalizeNode($unevaluatedProperties);

        return $this;
    }

    public function unevaluatedItems(bool|self|Reference $unevaluatedItems): self
    {
        if (is_bool($unevaluatedItems)) {
            $this->schema['unevaluatedItems'] = $unevaluatedItems;

            return $this;
        }

        $this->schema['unevaluatedItems'] = self::normalizeNode($unevaluatedItems);

        return $this;
    }

    public function propertyNames(self|Reference $propertyNames): self
    {
        $this->schema['propertyNames'] = self::normalizeNode($propertyNames);

        return $this;
    }

    public function patternProperty(string $pattern, self|Reference $schema): self
    {
        $patternProperties = $this->schema['patternProperties'] ?? [];

        if (!is_array($patternProperties)) {
            $patternProperties = [];
        }

        $patternProperties[$pattern] = self::normalizeNode($schema);
        $this->schema['patternProperties'] = $patternProperties;

        return $this;
    }

    public function dependentRequired(string $property, string ...$required): self
    {
        $dependentRequired = $this->schema['dependentRequired'] ?? [];

        if (!is_array($dependentRequired)) {
            $dependentRequired = [];
        }

        $dependentRequired[$property] = array_values($required);
        $this->schema['dependentRequired'] = $dependentRequired;

        return $this;
    }

    public function dependentSchema(string $property, self|Reference $schema): self
    {
        $dependentSchemas = $this->schema['dependentSchemas'] ?? [];

        if (!is_array($dependentSchemas)) {
            $dependentSchemas = [];
        }

        $dependentSchemas[$property] = self::normalizeNode($schema);
        $this->schema['dependentSchemas'] = $dependentSchemas;

        return $this;
    }

    public function xml(XmlBuilder $xml): self
    {
        $this->schema['xml'] = $xml->toArray();

        return $this;
    }

    public function example(mixed $example): self
    {
        $this->schema['example'] = $example;

        return $this;
    }

    public function examples(mixed ...$examples): self
    {
        $this->schema['examples'] = $examples;

        return $this;
    }

    public function contentEncoding(string $contentEncoding): self
    {
        $this->schema['contentEncoding'] = $contentEncoding;

        return $this;
    }

    public function contentMediaType(string $contentMediaType): self
    {
        $this->schema['contentMediaType'] = $contentMediaType;

        return $this;
    }

    public function contentSchema(self|Reference $contentSchema): self
    {
        $this->schema['contentSchema'] = self::normalizeNode($contentSchema);

        return $this;
    }

    /**
     * @param array<string, mixed> $fragment
     */
    public function merge(array $fragment): self
    {
        /** @var array<string, mixed> $merged */
        $merged = array_replace_recursive($this->schema, $fragment);
        $this->schema = $merged;

        return $this;
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return $this->schema;
    }
}
