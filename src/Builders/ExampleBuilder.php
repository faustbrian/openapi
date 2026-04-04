<?php declare(strict_types=1);

namespace Cline\OpenApi\Builders;

/**
 * Fluent builder for an OpenAPI Example Object.
 *
 * Represents a named example value that can be reused across parameter,
 * media type, or header definitions. Examples may provide an inline `value`
 * or reference an externally hosted document via `externalValue`.
 *
 * @see https://spec.openapis.org/oas/v3.1.0#example-object
 */
final class ExampleBuilder
{
    /**
     * Accumulated example fields.
     *
     * @var array<string, mixed>
     */
    private array $example = [];

    /**
     * Set a short summary of the example.
     *
     * @param string $summary One-line description suitable for a dropdown label.
     * @return self
     */
    public function summary(string $summary): self
    {
        $this->example['summary'] = $summary;

        return $this;
    }

    /**
     * Set a longer description of the example, accepting CommonMark.
     *
     * @param string $description Detailed description of the example.
     * @return self
     */
    public function description(string $description): self
    {
        $this->example['description'] = $description;

        return $this;
    }

    /**
     * Set an inline example value.
     *
     * Mutually exclusive with `externalValue()`. The value must be compatible
     * with the schema of the owning parameter or media type.
     *
     * @param mixed $value The literal example value.
     * @return self
     */
    public function value(mixed $value): self
    {
        $this->example['value'] = $value;

        return $this;
    }

    /**
     * Set a URL that points to the literal example value.
     *
     * Mutually exclusive with `value()`.
     *
     * @param string $externalValue Absolute URL to the example document.
     * @return self
     */
    public function externalValue(string $externalValue): self
    {
        $this->example['externalValue'] = $externalValue;

        return $this;
    }

    /**
     * Set an arbitrary vendor extension or additional field on the example object.
     *
     * @param string $key   Field key, conventionally prefixed with `x-` for extensions.
     * @param mixed  $value Field value.
     * @return self
     */
    public function extension(string $key, mixed $value): self
    {
        $this->example[$key] = $value;

        return $this;
    }

    /**
     * Serialize the example object to the array structure expected by the OpenAPI specification.
     *
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return $this->example;
    }
}
