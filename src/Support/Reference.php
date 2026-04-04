<?php declare(strict_types=1);

namespace Cline\OpenApi\Support;

use function sprintf;

/**
 * Represents an OpenAPI `$ref` pointer to a named component in the components object.
 *
 * Used wherever the OpenAPI specification permits a JSON Reference (`$ref`) in place of an inline object — for
 * example, referencing a shared schema, response, or parameter defined under `#/components`. Produces a single-key
 * array `['$ref' => '...']` that serialises directly into valid OpenAPI JSON or YAML.
 *
 * ```php $ref = OpenApi::ref('CreateCustomerRequest'); // Resolves to: #/components/schemas/CreateCustomerRequest
 *
 * $ref = OpenApi::ref('NotFound', 'responses'); // Resolves to: #/components/responses/NotFound ```
 *
 * @psalm-immutable
 */
final readonly class Reference
{
    /**
     * Create a new component reference.
     *
     * @param string $name          The name of the component being referenced, as registered
     *                              under the corresponding `componentType` key in the OpenAPI
     *                              document's `components` object (e.g. `'CreateCustomerRequest'`).
     * @param string $componentType The components sub-object that owns the target component.
     *                              Defaults to `'schemas'`. Other standard values include
     *                              `'responses'`, `'parameters'`, `'examples'`, `'requestBodies'`,
     *                              `'headers'`, `'securitySchemes'`, `'links'`, and `'callbacks'`.
     */
    public function __construct(
        public string $name,
        public ?string $componentType = 'schemas',
        public bool $raw = false,
    ) {}

    /**
     * Serialize the reference to the `$ref` array format expected by the OpenAPI specification.
     *
     * Returns a single-entry associative array whose key is the literal string `'$ref'` and whose value is the
     * fully-qualified JSON Pointer, e.g. `#/components/schemas/MySchema`.
     *
     * @return array<string, string>
     */
    public function toArray(): array
    {
        if ($this->raw || $this->componentType === null) {
            return ['$ref' => $this->name];
        }

        return ['$ref' => sprintf('#/components/%s/%s', $this->componentType, $this->name)];
    }
}
