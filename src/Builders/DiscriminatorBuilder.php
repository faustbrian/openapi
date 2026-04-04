<?php declare(strict_types=1);

namespace Cline\OpenApi\Builders;

use function is_array;

/**
 * Fluent builder for an OpenAPI Discriminator Object.
 *
 * The discriminator aids in polymorphic schema composition by specifying which
 * property in a JSON object determines the concrete schema to apply. Used in
 * conjunction with `oneOf`, `anyOf`, or `allOf` keywords.
 *
 * ```php
 * $schema = OpenApi::schema()
 *     ->oneOf(OpenApi::ref('Cat'), OpenApi::ref('Dog'))
 *     ->discriminatorObject(
 *         OpenApi::discriminator('petType')
 *             ->mapping('cat', '#/components/schemas/Cat')
 *             ->mapping('dog', '#/components/schemas/Dog')
 *     );
 * ```
 *
 * @see https://spec.openapis.org/oas/v3.1.0#discriminator-object
 */
final class DiscriminatorBuilder
{
    /**
     * Accumulated discriminator definition.
     *
     * @var array<string, mixed>
     */
    private array $discriminator;

    /**
     * Create a discriminator for the given property name.
     *
     * @param string $propertyName Name of the property in the payload that holds the type discriminator value.
     */
    public function __construct(string $propertyName)
    {
        $this->discriminator = ['propertyName' => $propertyName];
    }

    /**
     * Add a mapping from a discriminator value to a schema reference.
     *
     * @param string $value     The discriminator property value (e.g. `'cat'`).
     * @param string $reference JSON Pointer or URI reference to the target schema
     *                          (e.g. `'#/components/schemas/Cat'`).
     * @return self
     */
    public function mapping(string $value, string $reference): self
    {
        $mappings = $this->discriminator['mapping'] ?? [];

        if (!is_array($mappings)) {
            $mappings = [];
        }

        $mappings[$value] = $reference;
        $this->discriminator['mapping'] = $mappings;

        return $this;
    }

    /**
     * Serialize the discriminator to the array structure expected by the OpenAPI specification.
     *
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return $this->discriminator;
    }
}
