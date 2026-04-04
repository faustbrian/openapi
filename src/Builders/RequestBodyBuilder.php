<?php declare(strict_types=1);

namespace Cline\OpenApi\Builders;

use Cline\OpenApi\Support\Reference;

use function array_replace_recursive;
use function is_array;

/**
 * Fluent builder for an OpenAPI Request Body Object.
 *
 * Describes the body of an HTTP request, including its MIME type, schema,
 * and whether it is required. The `jsonContent()` convenience method handles
 * the common `application/json` case with optional inline examples.
 *
 * ```php
 * $body = OpenApi::requestBody()
 *     ->required()
 *     ->jsonContent(OpenApi::ref('CreateCustomerRequest'));
 * ```
 *
 * @see https://spec.openapis.org/oas/v3.1.0#request-body-object
 */
final class RequestBodyBuilder
{
    /**
     * Accumulated request body definition fields.
     *
     * @var array<string, mixed>
     */
    private array $requestBody = [];

    /**
     * Set a description of the request body, accepting CommonMark.
     *
     * @param string $description Human-readable explanation of the expected body.
     * @return self
     */
    public function description(string $description): self
    {
        $this->requestBody['description'] = $description;

        return $this;
    }

    /**
     * Add a media type entry to the `content` map.
     *
     * Each call registers one MIME type; call repeatedly for multiple types.
     *
     * @param string           $contentType MIME type (e.g. `'application/json'`, `'multipart/form-data'`).
     * @param MediaTypeBuilder $mediaType   Configured media type builder for this content type.
     * @return self
     */
    public function content(string $contentType, MediaTypeBuilder $mediaType): self
    {
        $contentMap = $this->requestBody['content'] ?? [];

        if (!is_array($contentMap)) {
            $contentMap = [];
        }

        $contentMap[$contentType] = $mediaType->toArray();
        $this->requestBody['content'] = $contentMap;

        return $this;
    }

    /**
     * Mark the request body as required.
     *
     * @param bool $required Pass `false` to explicitly mark as optional.
     * @return self
     */
    public function required(bool $required = true): self
    {
        $this->requestBody['required'] = $required;

        return $this;
    }

    /**
     * Deep-merge a raw array fragment into the request body definition.
     *
     * @param array<string, mixed> $fragment Raw key-value pairs to merge.
     * @return self
     */
    public function merge(array $fragment): self
    {
        /** @var array<string, mixed> $merged */
        $merged = array_replace_recursive($this->requestBody, $fragment);
        $this->requestBody = $merged;

        return $this;
    }

    /**
     * Set an arbitrary vendor extension or additional field on the request body object.
     *
     * @param string $key   Field key, conventionally prefixed with `x-` for extensions.
     * @param mixed  $value Field value.
     * @return self
     */
    public function extension(string $key, mixed $value): self
    {
        $this->requestBody[$key] = $value;

        return $this;
    }

    /**
     * Convenience method to add a JSON content entry with an optional inline examples map.
     *
     * Builds a `content` entry for the given content type using the provided schema
     * and example values. Examples are wrapped in `{"value": ...}` objects as required
     * by the OpenAPI specification.
     *
     * @param SchemaBuilder|Reference $schema      Schema for the JSON payload.
     * @param string                  $contentType MIME type; defaults to `'application/json'`.
     * @param array<string, mixed>    $examples    Named example values keyed by example name.
     * @return self
     */
    public function jsonContent(
        SchemaBuilder|Reference $schema,
        string $contentType = 'application/json',
        array $examples = [],
    ): self {
        $content = [
            'schema' => $schema->toArray(),
        ];

        if ($examples !== []) {
            $content['examples'] = [];

            foreach ($examples as $name => $example) {
                $content['examples'][$name] = ['value' => $example];
            }
        }

        $contentMap = $this->requestBody['content'] ?? [];

        if (!is_array($contentMap)) {
            $contentMap = [];
        }

        $contentMap[$contentType] = $content;
        $this->requestBody['content'] = $contentMap;

        return $this;
    }

    /**
     * Serialize the request body object to the array structure expected by the OpenAPI specification.
     *
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return $this->requestBody;
    }
}
