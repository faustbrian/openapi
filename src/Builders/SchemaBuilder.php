<?php declare(strict_types=1);

namespace Cline\OpenApi\Builders;

use Cline\OpenApi\Support\Reference;

use function array_map;
use function array_replace_recursive;
use function array_values;
use function is_array;
use function is_bool;
use function is_string;

/**
 * Fluent builder for an OpenAPI Schema Object.
 *
 * Implements the JSON Schema 2020-12 subset supported by OpenAPI 3.1, covering
 * primitive types, string/number constraints, object and array structures,
 * combining keywords (`allOf`, `anyOf`, `oneOf`, `not`), conditional schemas
 * (`dependentRequired`, `dependentSchemas`), and metadata annotations.
 *
 * ```php
 * $schema = OpenApi::schema()
 *     ->object()
 *     ->required('name', 'email')
 *     ->property('name', OpenApi::schema()->string()->minLength(1)->maxLength(255))
 *     ->property('email', OpenApi::schema()->string()->format('email'))
 *     ->property('age', OpenApi::schema()->integer()->minimum(0)->nullable());
 * ```
 *
 * @see https://spec.openapis.org/oas/v3.1.0#schema-object
 */
final class SchemaBuilder
{
    /**
     * Accumulated schema definition fields.
     *
     * @var array<string, mixed>
     */
    private array $schema = [];

    /**
     * Create a new schema builder instance.
     *
     * Convenience alternative to `new SchemaBuilder()` for use in static contexts.
     *
     * @return self
     */
    public static function make(): self
    {
        return new self();
    }

    /**
     * Normalize a schema node or reference to its array representation.
     *
     * Used internally to uniformly serialize both inline schema builders and
     * `$ref` references before storing them in the schema definition.
     *
     * @param self|Reference $node Inline schema or reference object.
     * @return array<string, mixed>
     */
    public static function normalizeNode(self|Reference $node): array
    {
        return $node instanceof self ? $node->toArray() : $node->toArray();
    }

    /**
     * Set a description for this schema, accepting CommonMark.
     *
     * @param string $description Human-readable explanation of the schema's purpose.
     * @return self
     */
    public function description(string $description): self
    {
        $this->schema['description'] = $description;

        return $this;
    }

    /**
     * Set a title annotation for the schema.
     *
     * @param string $title Short, human-readable label for the schema.
     * @return self
     */
    public function title(string $title): self
    {
        $this->schema['title'] = $title;

        return $this;
    }

    /**
     * Set the schema type to `object`.
     *
     * @return self
     */
    public function object(): self
    {
        $this->schema['type'] = 'object';

        return $this;
    }

    /**
     * Set the schema type to `string`.
     *
     * @return self
     */
    public function string(): self
    {
        $this->schema['type'] = 'string';

        return $this;
    }

    /**
     * Set the schema type to `integer`.
     *
     * @return self
     */
    public function integer(): self
    {
        $this->schema['type'] = 'integer';

        return $this;
    }

    /**
     * Set the schema type to `boolean`.
     *
     * @return self
     */
    public function boolean(): self
    {
        $this->schema['type'] = 'boolean';

        return $this;
    }

    /**
     * Set the schema type to `null`.
     *
     * @return self
     */
    public function null(): self
    {
        $this->schema['type'] = 'null';

        return $this;
    }

    /**
     * Set the schema type to `number` (floating-point or integer).
     *
     * @return self
     */
    public function number(): self
    {
        $this->schema['type'] = 'number';

        return $this;
    }

    /**
     * Set the format annotation for the schema type (e.g. `'date-time'`, `'uuid'`, `'email'`).
     *
     * @param string $format Format identifier as defined by JSON Schema or custom extension.
     * @return self
     */
    public function format(string $format): self
    {
        $this->schema['format'] = $format;

        return $this;
    }

    /**
     * Restrict the schema to a single constant value.
     *
     * @param mixed $value The only valid value for this schema.
     * @return self
     */
    public function const(mixed $value): self
    {
        $this->schema['const'] = $value;

        return $this;
    }

    /**
     * Set the default value for the schema.
     *
     * @param mixed $value Default value used when the field is absent.
     * @return self
     */
    public function default(mixed $value): self
    {
        $this->schema['default'] = $value;

        return $this;
    }

    /**
     * Mark the schema as deprecated.
     *
     * @param bool $deprecated Pass `false` to explicitly un-mark as deprecated.
     * @return self
     */
    public function deprecated(bool $deprecated = true): self
    {
        $this->schema['deprecated'] = $deprecated;

        return $this;
    }

    /**
     * Restrict the field to read-only access (present in responses, omitted from requests).
     *
     * @param bool $readOnly Pass `false` to explicitly disable read-only.
     * @return self
     */
    public function readOnly(bool $readOnly = true): self
    {
        $this->schema['readOnly'] = $readOnly;

        return $this;
    }

    /**
     * Restrict the field to write-only access (accepted in requests, omitted from responses).
     *
     * @param bool $writeOnly Pass `false` to explicitly disable write-only.
     * @return self
     */
    public function writeOnly(bool $writeOnly = true): self
    {
        $this->schema['writeOnly'] = $writeOnly;

        return $this;
    }

    /**
     * Allow `null` as a valid value by expanding the `type` to an array including `'null'`.
     *
     * When the current `type` is a string (e.g. `'string'`), it is converted to
     * `['string', 'null']`. Calling with `$nullable = false` is a no-op.
     *
     * @param bool $nullable Pass `false` to skip — useful for conditional calls.
     * @return self
     */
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

    /**
     * Restrict valid values to an enumerated set.
     *
     * @param mixed ...$values Allowed values.
     * @return self
     */
    public function enum(mixed ...$values): self
    {
        $this->schema['enum'] = $values;

        return $this;
    }

    /**
     * Require the value to be valid against all of the given schemas.
     *
     * @param self|Reference ...$schemas Schemas that must all be satisfied.
     * @return self
     */
    public function allOf(self|Reference ...$schemas): self
    {
        $this->schema['allOf'] = array_map(self::normalizeNode(...), $schemas);

        return $this;
    }

    /**
     * Require the value to be valid against at least one of the given schemas.
     *
     * @param self|Reference ...$schemas Candidate schemas.
     * @return self
     */
    public function anyOf(self|Reference ...$schemas): self
    {
        $this->schema['anyOf'] = array_map(self::normalizeNode(...), $schemas);

        return $this;
    }

    /**
     * Require the value to be valid against exactly one of the given schemas.
     *
     * @param self|Reference ...$schemas Mutually exclusive candidate schemas.
     * @return self
     */
    public function oneOf(self|Reference ...$schemas): self
    {
        $this->schema['oneOf'] = array_map(self::normalizeNode(...), $schemas);

        return $this;
    }

    /**
     * Require the value to be invalid against the given schema.
     *
     * @param self|Reference $schema Schema that must not match.
     * @return self
     */
    public function not(self|Reference $schema): self
    {
        $this->schema['not'] = self::normalizeNode($schema);

        return $this;
    }

    /**
     * Set a simple discriminator using just a property name.
     *
     * For a discriminator with a mapping use {@see discriminatorObject()} instead.
     *
     * @param string $propertyName Name of the property used to select the correct sub-schema.
     * @return self
     */
    public function discriminator(string $propertyName): self
    {
        $this->schema['discriminator'] = ['propertyName' => $propertyName];

        return $this;
    }

    /**
     * Set a fully-configured discriminator object with an optional mapping.
     *
     * @param DiscriminatorBuilder $discriminator Configured discriminator builder.
     * @return self
     */
    public function discriminatorObject(DiscriminatorBuilder $discriminator): self
    {
        $this->schema['discriminator'] = $discriminator->toArray();

        return $this;
    }

    /**
     * Set the inclusive minimum value for numeric types.
     *
     * @param int|float $minimum Minimum allowed value (inclusive).
     * @return self
     */
    public function minimum(int|float $minimum): self
    {
        $this->schema['minimum'] = $minimum;

        return $this;
    }

    /**
     * Set the inclusive maximum value for numeric types.
     *
     * @param int|float $maximum Maximum allowed value (inclusive).
     * @return self
     */
    public function maximum(int|float $maximum): self
    {
        $this->schema['maximum'] = $maximum;

        return $this;
    }

    /**
     * Set an exclusive minimum value for numeric types.
     *
     * @param int|float $minimum Exclusive lower bound; the value must be strictly greater.
     * @return self
     */
    public function exclusiveMinimum(int|float $minimum): self
    {
        $this->schema['exclusiveMinimum'] = $minimum;

        return $this;
    }

    /**
     * Set an exclusive maximum value for numeric types.
     *
     * @param int|float $maximum Exclusive upper bound; the value must be strictly less.
     * @return self
     */
    public function exclusiveMaximum(int|float $maximum): self
    {
        $this->schema['exclusiveMaximum'] = $maximum;

        return $this;
    }

    /**
     * Require numeric values to be a multiple of the given divisor.
     *
     * @param int|float $multipleOf Positive divisor.
     * @return self
     */
    public function multipleOf(int|float $multipleOf): self
    {
        $this->schema['multipleOf'] = $multipleOf;

        return $this;
    }

    /**
     * Set the minimum number of characters for string types.
     *
     * @param int $minLength Minimum character count (inclusive).
     * @return self
     */
    public function minLength(int $minLength): self
    {
        $this->schema['minLength'] = $minLength;

        return $this;
    }

    /**
     * Set the maximum number of characters for string types.
     *
     * @param int $maxLength Maximum character count (inclusive).
     * @return self
     */
    public function maxLength(int $maxLength): self
    {
        $this->schema['maxLength'] = $maxLength;

        return $this;
    }

    /**
     * Set a regular expression pattern that string values must match.
     *
     * @param string $pattern ECMAScript-compatible regular expression.
     * @return self
     */
    public function pattern(string $pattern): self
    {
        $this->schema['pattern'] = $pattern;

        return $this;
    }

    /**
     * Set the schema type to `array` and define the schema for its items.
     *
     * Convenience method that combines setting `type: array` and `items` in one call.
     *
     * @param self|Reference $items Schema or reference describing each element.
     * @return self
     */
    public function arrayOf(self|Reference $items): self
    {
        $this->schema['type'] = 'array';
        $this->schema['items'] = self::normalizeNode($items);

        return $this;
    }

    /**
     * Set the schema for array item validation without setting `type: array`.
     *
     * Use `arrayOf()` when you also want `type: array` set automatically.
     *
     * @param self|Reference $items Schema or reference describing each element.
     * @return self
     */
    public function items(self|Reference $items): self
    {
        $this->schema['items'] = self::normalizeNode($items);

        return $this;
    }

    /**
     * Set schemas for positionally-typed tuple items (JSON Schema `prefixItems`).
     *
     * @param self|Reference ...$items Schemas for each tuple position in order.
     * @return self
     */
    public function prefixItems(self|Reference ...$items): self
    {
        $this->schema['prefixItems'] = array_map(self::normalizeNode(...), $items);

        return $this;
    }

    /**
     * Require at least one array item to match the given schema.
     *
     * @param self|Reference $schema Schema that at least one item must satisfy.
     * @return self
     */
    public function contains(self|Reference $schema): self
    {
        $this->schema['contains'] = self::normalizeNode($schema);

        return $this;
    }

    /**
     * Set the minimum number of items in an array.
     *
     * @param int $minItems Minimum item count (inclusive).
     * @return self
     */
    public function minItems(int $minItems): self
    {
        $this->schema['minItems'] = $minItems;

        return $this;
    }

    /**
     * Set the minimum number of items that must match the `contains` schema.
     *
     * @param int $minContains Minimum match count.
     * @return self
     */
    public function minContains(int $minContains): self
    {
        $this->schema['minContains'] = $minContains;

        return $this;
    }

    /**
     * Set the maximum number of items that may match the `contains` schema.
     *
     * @param int $maxContains Maximum match count.
     * @return self
     */
    public function maxContains(int $maxContains): self
    {
        $this->schema['maxContains'] = $maxContains;

        return $this;
    }

    /**
     * Set the maximum number of items in an array.
     *
     * @param int $maxItems Maximum item count (inclusive).
     * @return self
     */
    public function maxItems(int $maxItems): self
    {
        $this->schema['maxItems'] = $maxItems;

        return $this;
    }

    /**
     * Require array items to be unique.
     *
     * @param bool $uniqueItems Pass `false` to explicitly allow duplicates.
     * @return self
     */
    public function uniqueItems(bool $uniqueItems = true): self
    {
        $this->schema['uniqueItems'] = $uniqueItems;

        return $this;
    }

    /**
     * Declare which object properties are required.
     *
     * Pass property names as variadic arguments; the array is always re-indexed.
     *
     * @param string ...$properties Names of required properties.
     * @return self
     */
    public function required(string ...$properties): self
    {
        $this->schema['required'] = array_values($properties);

        return $this;
    }

    /**
     * Set the minimum number of properties an object must contain.
     *
     * @param int $minProperties Minimum property count (inclusive).
     * @return self
     */
    public function minProperties(int $minProperties): self
    {
        $this->schema['minProperties'] = $minProperties;

        return $this;
    }

    /**
     * Set the maximum number of properties an object may contain.
     *
     * @param int $maxProperties Maximum property count (inclusive).
     * @return self
     */
    public function maxProperties(int $maxProperties): self
    {
        $this->schema['maxProperties'] = $maxProperties;

        return $this;
    }

    /**
     * Add a named property definition to the object schema.
     *
     * Each call registers one property; call repeatedly to build up the properties map.
     *
     * @param string         $name   Property name as it appears in the JSON object.
     * @param self|Reference $schema Schema or reference describing the property's value.
     * @return self
     */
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

    /**
     * Control whether additional properties are allowed and how they are validated.
     *
     * Pass `false` to forbid additional properties, `true` to allow any,
     * or a schema to validate each additional property's value.
     *
     * @param bool|self|Reference $additionalProperties `false` to forbid, `true` to allow any, or a schema.
     * @return self
     */
    public function additionalProperties(bool|self|Reference $additionalProperties): self
    {
        if (is_bool($additionalProperties)) {
            $this->schema['additionalProperties'] = $additionalProperties;

            return $this;
        }

        $this->schema['additionalProperties'] = self::normalizeNode($additionalProperties);

        return $this;
    }

    /**
     * Control validation of properties not covered by `properties`, `patternProperties`, or `additionalProperties`.
     *
     * @param bool|self|Reference $unevaluatedProperties `false` to forbid, `true` to allow any, or a schema.
     * @return self
     */
    public function unevaluatedProperties(bool|self|Reference $unevaluatedProperties): self
    {
        if (is_bool($unevaluatedProperties)) {
            $this->schema['unevaluatedProperties'] = $unevaluatedProperties;

            return $this;
        }

        $this->schema['unevaluatedProperties'] = self::normalizeNode($unevaluatedProperties);

        return $this;
    }

    /**
     * Control validation of array items not covered by `items` or `prefixItems`.
     *
     * @param bool|self|Reference $unevaluatedItems `false` to forbid, `true` to allow any, or a schema.
     * @return self
     */
    public function unevaluatedItems(bool|self|Reference $unevaluatedItems): self
    {
        if (is_bool($unevaluatedItems)) {
            $this->schema['unevaluatedItems'] = $unevaluatedItems;

            return $this;
        }

        $this->schema['unevaluatedItems'] = self::normalizeNode($unevaluatedItems);

        return $this;
    }

    /**
     * Set a schema that all property names in the object must satisfy.
     *
     * @param self|Reference $propertyNames Schema that each property name (a string) must match.
     * @return self
     */
    public function propertyNames(self|Reference $propertyNames): self
    {
        $this->schema['propertyNames'] = self::normalizeNode($propertyNames);

        return $this;
    }

    /**
     * Add a pattern-matched property schema for properties whose names match the given regex.
     *
     * @param string         $pattern ECMAScript regex; properties with matching names are validated against the schema.
     * @param self|Reference $schema  Schema applied to values of matching properties.
     * @return self
     */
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

    /**
     * Declare that when `$property` is present, the listed properties are also required.
     *
     * @param string    $property Name of the controlling property.
     * @param string ...$required Names of properties required when `$property` is present.
     * @return self
     */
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

    /**
     * Apply a sub-schema conditionally when `$property` is present in the object.
     *
     * @param string         $property Controlling property name.
     * @param self|Reference $schema   Sub-schema applied when the property is present.
     * @return self
     */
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

    /**
     * Attach XML metadata describing how this schema maps to an XML representation.
     *
     * @param XmlBuilder $xml Configured XML builder.
     * @return self
     */
    public function xml(XmlBuilder $xml): self
    {
        $this->schema['xml'] = $xml->toArray();

        return $this;
    }

    /**
     * Set an inline example value for the schema.
     *
     * @param mixed $example Example value conforming to this schema.
     * @return self
     */
    public function example(mixed $example): self
    {
        $this->schema['example'] = $example;

        return $this;
    }

    /**
     * Set multiple example values for the schema (JSON Schema `examples` keyword).
     *
     * @param mixed ...$examples Example values conforming to this schema.
     * @return self
     */
    public function examples(mixed ...$examples): self
    {
        $this->schema['examples'] = $examples;

        return $this;
    }

    /**
     * Set the content encoding for string values carrying binary or encoded data.
     *
     * Common values: `'base64'`, `'base64url'`, `'quoted-printable'`.
     *
     * @param string $contentEncoding Encoding identifier as defined by RFC 4648 or MIME.
     * @return self
     */
    public function contentEncoding(string $contentEncoding): self
    {
        $this->schema['contentEncoding'] = $contentEncoding;

        return $this;
    }

    /**
     * Set the media type of the string value when it carries encoded content.
     *
     * @param string $contentMediaType MIME type (e.g. `'application/json'`, `'image/png'`).
     * @return self
     */
    public function contentMediaType(string $contentMediaType): self
    {
        $this->schema['contentMediaType'] = $contentMediaType;

        return $this;
    }

    /**
     * Set a schema to validate the decoded content of an encoded string property.
     *
     * Used in conjunction with `contentMediaType()` and `contentEncoding()`.
     *
     * @param self|Reference $contentSchema Schema applied after decoding.
     * @return self
     */
    public function contentSchema(self|Reference $contentSchema): self
    {
        $this->schema['contentSchema'] = self::normalizeNode($contentSchema);

        return $this;
    }

    /**
     * Deep-merge a raw array fragment into the schema definition.
     *
     * @param array<string, mixed> $fragment Raw key-value pairs to merge.
     * @return self
     */
    public function merge(array $fragment): self
    {
        /** @var array<string, mixed> $merged */
        $merged = array_replace_recursive($this->schema, $fragment);
        $this->schema = $merged;

        return $this;
    }

    /**
     * Serialize the schema object to the array structure expected by the OpenAPI specification.
     *
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return $this->schema;
    }
}
