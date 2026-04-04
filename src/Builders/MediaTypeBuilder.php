<?php declare(strict_types=1);

namespace Cline\OpenApi\Builders;

use Cline\OpenApi\Support\Reference;

use function is_array;
use function sprintf;

/**
 * Fluent builder for an OpenAPI Media Type Object.
 *
 * Describes the schema, examples, and encoding for a specific MIME type
 * used in a request body or response body content map. Each entry in the
 * `content` map of a {@see RequestBodyBuilder} or {@see ResponseBuilder}
 * is a media type object.
 *
 * ```php
 * $mediaType = OpenApi::mediaType()
 *     ->schema(OpenApi::schema()->object()->property('id', OpenApi::schema()->integer()))
 *     ->example(['id' => 1]);
 * ```
 *
 * @see https://spec.openapis.org/oas/v3.1.0#media-type-object
 */
final class MediaTypeBuilder
{
    /**
     * Accumulated media type definition fields.
     *
     * @var array<string, mixed>
     */
    private array $mediaType = [];

    /**
     * Set the schema that describes the media type's payload structure.
     *
     * @param SchemaBuilder|Reference $schema Inline schema or `$ref` reference to a component schema.
     * @return self
     */
    public function schema(SchemaBuilder|Reference $schema): self
    {
        $this->mediaType['schema'] = $schema->toArray();

        return $this;
    }

    /**
     * Set an inline example value for the media type.
     *
     * Mutually exclusive with `exampleReference()` — only one example mechanism should be used.
     *
     * @param mixed $value Example value compatible with the media type's schema.
     * @return self
     */
    public function example(mixed $value): self
    {
        $this->mediaType['example'] = $value;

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
        $examples = $this->mediaType['examples'] ?? [];

        if (!is_array($examples)) {
            $examples = [];
        }

        $examples[$name] = ['$ref' => sprintf('#/components/examples/%s', $referenceName)];
        $this->mediaType['examples'] = $examples;

        return $this;
    }

    /**
     * Add an encoding definition for a specific property in a multipart or form-encoded body.
     *
     * Only applicable when the media type is `multipart/form-data` or
     * `application/x-www-form-urlencoded`. The `$property` name must correspond
     * to a property defined in the schema.
     *
     * @param string          $property Name of the schema property this encoding applies to.
     * @param EncodingBuilder $encoding Configured encoding builder for the property.
     * @return self
     */
    public function encoding(string $property, EncodingBuilder $encoding): self
    {
        $encodings = $this->mediaType['encoding'] ?? [];

        if (!is_array($encodings)) {
            $encodings = [];
        }

        $encodings[$property] = $encoding->toArray();
        $this->mediaType['encoding'] = $encodings;

        return $this;
    }

    /**
     * Set an arbitrary vendor extension or additional field on the media type object.
     *
     * @param string $key   Field key, conventionally prefixed with `x-` for extensions.
     * @param mixed  $value Field value.
     * @return self
     */
    public function extension(string $key, mixed $value): self
    {
        $this->mediaType[$key] = $value;

        return $this;
    }

    /**
     * Serialize the media type object to the array structure expected by the OpenAPI specification.
     *
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return $this->mediaType;
    }
}
