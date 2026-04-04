<?php declare(strict_types=1);

namespace Cline\OpenApi\Builders;

use function array_replace_recursive;
use function is_array;
use function sprintf;

/**
 * Fluent builder for an OpenAPI Header Object.
 *
 * Describes a single HTTP response header or a header used in multipart
 * encoding. The schema is required and provided via the constructor.
 *
 * ```php
 * $header = OpenApi::header(OpenApi::schema()->string()->format('uuid'))
 *     ->description('Unique request trace identifier.')
 *     ->required();
 * ```
 *
 * @see https://spec.openapis.org/oas/v3.1.0#header-object
 */
final class HeaderBuilder
{
    /**
     * Whether the header is required to be present in the response.
     *
     * @var bool
     */
    private bool $required = false;

    /**
     * Accumulated header definition fields (excluding schema and required).
     *
     * @var array<string, mixed>
     */
    private array $definition = [];

    /**
     * Create a header builder with the given schema.
     *
     * @param SchemaBuilder $schema Schema that defines the header's type and constraints.
     */
    public function __construct(
        private readonly SchemaBuilder $schema,
    ) {}

    /**
     * Mark the header as required.
     *
     * @param bool $required Pass `false` to explicitly mark as optional.
     * @return self
     */
    public function required(bool $required = true): self
    {
        $this->required = $required;

        return $this;
    }

    /**
     * Set a description for the header.
     *
     * @param string $description CommonMark-compatible description.
     * @return self
     */
    public function description(string $description): self
    {
        $this->definition['description'] = $description;

        return $this;
    }

    /**
     * Mark the header as deprecated.
     *
     * @param bool $deprecated Pass `false` to explicitly un-mark as deprecated.
     * @return self
     */
    public function deprecated(bool $deprecated = true): self
    {
        $this->definition['deprecated'] = $deprecated;

        return $this;
    }

    /**
     * Set an inline example value for the header.
     *
     * @param mixed $value Example value compatible with the header's schema.
     * @return self
     */
    public function example(mixed $value): self
    {
        $this->definition['example'] = $value;

        return $this;
    }

    /**
     * Add a named example reference pointing to a component under `components.examples`.
     *
     * @param string $name          Display name for this example entry in the `examples` map.
     * @param string $referenceName Component name as registered in the OpenAPI document.
     * @return self
     */
    public function exampleReference(string $name, string $referenceName): self
    {
        $examples = $this->definition['examples'] ?? [];

        if (!is_array($examples)) {
            $examples = [];
        }

        $examples[$name] = ['$ref' => sprintf('#/components/examples/%s', $referenceName)];
        $this->definition['examples'] = $examples;

        return $this;
    }

    /**
     * Deep-merge a raw array fragment into the header definition.
     *
     * @param array<string, mixed> $fragment Raw key-value pairs to merge.
     * @return self
     */
    public function merge(array $fragment): self
    {
        /** @var array<string, mixed> $merged */
        $merged = array_replace_recursive($this->definition, $fragment);
        $this->definition = $merged;

        return $this;
    }

    /**
     * Set an arbitrary vendor extension or additional field on the header object.
     *
     * @param string $key   Field key, conventionally prefixed with `x-` for extensions.
     * @param mixed  $value Field value.
     * @return self
     */
    public function extension(string $key, mixed $value): self
    {
        $this->definition[$key] = $value;

        return $this;
    }

    /**
     * Serialize the header object to the array structure expected by the OpenAPI specification.
     *
     * The `required` and `schema` fields are always appended last to ensure
     * they are present in the output regardless of the order methods were called.
     *
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            ...$this->definition,
            'required' => $this->required,
            'schema' => $this->schema->toArray(),
        ];
    }
}
