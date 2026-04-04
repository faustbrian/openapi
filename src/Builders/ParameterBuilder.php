<?php declare(strict_types=1);

namespace Cline\OpenApi\Builders;

use Cline\OpenApi\Enums\ParameterLocation;
use Cline\OpenApi\Support\Reference;

use function array_replace_recursive;
use function is_array;
use function sprintf;

/**
 * Fluent builder for an OpenAPI Parameter Object.
 *
 * Describes a single operation parameter identified by its name and location.
 * Path parameters are automatically marked as required. Supports inline schemas,
 * component schema references, and the full serialization style vocabulary.
 *
 * ```php
 * $pageParam = OpenApi::parameter('page', ParameterLocation::Query)
 *     ->description('Page number for pagination.')
 *     ->schema(OpenApi::schema()->integer()->minimum(1)->default(1));
 * ```
 *
 * @see https://spec.openapis.org/oas/v3.1.0#parameter-object
 */
final class ParameterBuilder
{
    /**
     * Accumulated parameter definition fields.
     *
     * Pre-populated with `name`, `in`, and `required` by the constructor.
     * Path parameters are required by default per the OpenAPI specification.
     *
     * @var array<string, mixed>
     */
    private array $parameter;

    /**
     * Create a parameter builder for the given name and location.
     *
     * Path parameters are automatically marked `required: true` as mandated
     * by the OpenAPI specification.
     *
     * @param string            $name     Parameter name as it appears in the path template or query string.
     * @param ParameterLocation $location Location of the parameter: path, query, header, or cookie.
     */
    public function __construct(string $name, ParameterLocation $location)
    {
        $this->parameter = [
            'name' => $name,
            'in' => $location->value,
            'required' => $location === ParameterLocation::Path,
        ];
    }

    /**
     * Set a description for the parameter, accepting CommonMark.
     *
     * @param string $description Human-readable explanation of the parameter's purpose and expected values.
     * @return self
     */
    public function description(string $description): self
    {
        $this->parameter['description'] = $description;

        return $this;
    }

    /**
     * Override the `required` flag for this parameter.
     *
     * Path parameters ignore this and remain required regardless.
     *
     * @param bool $required Pass `false` to explicitly mark as optional.
     * @return self
     */
    public function required(bool $required = true): self
    {
        $this->parameter['required'] = $required;

        return $this;
    }

    /**
     * Mark the parameter as deprecated.
     *
     * @param bool $deprecated Pass `false` to explicitly un-mark as deprecated.
     * @return self
     */
    public function deprecated(bool $deprecated = true): self
    {
        $this->parameter['deprecated'] = $deprecated;

        return $this;
    }

    /**
     * Allow the parameter to receive an empty string value.
     *
     * Applicable only for query parameters.
     *
     * @param bool $allowEmptyValue Pass `false` to disallow empty values.
     * @return self
     */
    public function allowEmptyValue(bool $allowEmptyValue = true): self
    {
        $this->parameter['allowEmptyValue'] = $allowEmptyValue;

        return $this;
    }

    /**
     * Allow reserved characters in the parameter value without percent-encoding.
     *
     * Applicable only for query parameters. Corresponds to the RFC 3986
     * reserved character set.
     *
     * @param bool $allowReserved Pass `false` to require percent-encoding.
     * @return self
     */
    public function allowReserved(bool $allowReserved = true): self
    {
        $this->parameter['allowReserved'] = $allowReserved;

        return $this;
    }

    /**
     * Set the serialization style for the parameter value.
     *
     * Common values: `'simple'`, `'form'`, `'matrix'`, `'label'`,
     * `'spaceDelimited'`, `'pipeDelimited'`, `'deepObject'`.
     *
     * @param string $style Serialization style identifier.
     * @return self
     */
    public function style(string $style): self
    {
        $this->parameter['style'] = $style;

        return $this;
    }

    /**
     * Control whether array or object values are exploded into separate parameters.
     *
     * @param bool $explode Pass `false` to serialize arrays/objects as a single value.
     * @return self
     */
    public function explode(bool $explode = true): self
    {
        $this->parameter['explode'] = $explode;

        return $this;
    }

    /**
     * Set the schema that describes the parameter's type and constraints.
     *
     * @param SchemaBuilder|Reference $schema Inline schema or `$ref` reference to a component schema.
     * @return self
     */
    public function schema(SchemaBuilder|Reference $schema): self
    {
        $this->parameter['schema'] = $schema->toArray();

        return $this;
    }

    /**
     * Set an inline example value for the parameter.
     *
     * @param mixed $value Example value compatible with the parameter's schema.
     * @return self
     */
    public function example(mixed $value): self
    {
        $this->parameter['example'] = $value;

        return $this;
    }

    /**
     * Add a named example reference pointing to a component under `components.examples`.
     *
     * @param string $name          Display name for this example entry in the `examples` map.
     * @param string $referenceName Component name as registered under `components.examples`.
     * @return self
     */
    public function exampleReference(string $name, string $referenceName): self
    {
        $examples = $this->parameter['examples'] ?? [];

        if (!is_array($examples)) {
            $examples = [];
        }

        $examples[$name] = ['$ref' => sprintf('#/components/examples/%s', $referenceName)];
        $this->parameter['examples'] = $examples;

        return $this;
    }

    /**
     * Set the content map for complex parameter serialization.
     *
     * Use as an alternative to `schema()` when the parameter's serialization
     * requires a media type object. The map must contain exactly one entry.
     *
     * @param string            $contentType MIME type for this content entry (e.g. `'application/json'`).
     * @param MediaTypeBuilder  $mediaType   Configured media type builder.
     * @return self
     */
    public function content(string $contentType, MediaTypeBuilder $mediaType): self
    {
        $content = $this->parameter['content'] ?? [];

        if (!is_array($content)) {
            $content = [];
        }

        $content[$contentType] = $mediaType->toArray();
        $this->parameter['content'] = $content;

        return $this;
    }

    /**
     * Deep-merge a raw array fragment into the parameter definition.
     *
     * @param array<string, mixed> $fragment Raw key-value pairs to merge.
     * @return self
     */
    public function merge(array $fragment): self
    {
        /** @var array<string, mixed> $merged */
        $merged = array_replace_recursive($this->parameter, $fragment);
        $this->parameter = $merged;

        return $this;
    }

    /**
     * Set an arbitrary vendor extension or additional field on the parameter object.
     *
     * @param string $key   Field key, conventionally prefixed with `x-` for extensions.
     * @param mixed  $value Field value.
     * @return self
     */
    public function extension(string $key, mixed $value): self
    {
        $this->parameter[$key] = $value;

        return $this;
    }

    /**
     * Serialize the parameter object to the array structure expected by the OpenAPI specification.
     *
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return $this->parameter;
    }
}
