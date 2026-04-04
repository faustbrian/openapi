<?php declare(strict_types=1);

namespace Cline\OpenApi\Laravel\Scaffolding;

use Cline\OpenApi\Builders\ApiVersionBuilder;
use Cline\OpenApi\Contracts\ApiVersionSpecificationInterface;

/**
 * Base class for generated API version specifications that delegate endpoint and schema
 * registration to scaffold-generated registry classes.
 *
 * Concrete subclasses are produced by the scaffolding workflow alongside the generated
 * endpoint and schema registry files. The `describe()` method is sealed: it calls the
 * abstract `configure()` to allow subclasses to set metadata (title, version, servers,
 * security), then automatically registers all endpoints from the generated endpoint
 * registry and all schema components from the generated schema registry (if present).
 *
 * To create a scaffolded API version specification, extend this class and implement
 * `configure()` and `generatedEndpointRegistryClass()`:
 *
 * ```php
 * final class GeneratedCustomersApiVersion extends AbstractGeneratedApiVersionSpecification
 * {
 *     protected function configure(ApiVersionBuilder $version): ApiVersionBuilder
 *     {
 *         return $version->title('Customers API')->version('1.0.0');
 *     }
 *
 *     protected function generatedEndpointRegistryClass(): string
 *     {
 *         return GeneratedEndpointRegistry::class;
 *     }
 * }
 * ```
 */
abstract class AbstractGeneratedApiVersionSpecification implements ApiVersionSpecificationInterface
{
    /**
     * Build the version document by combining manual configuration with auto-registered scaffolding.
     *
     * Calls {@see configure()} first, then registers all endpoints from the endpoint registry,
     * then registers all schema components from the schema registry (when present).
     *
     * @param ApiVersionBuilder $version Fresh builder instance provided by the generator.
     * @return ApiVersionBuilder The fully configured builder.
     */
    final public function describe(ApiVersionBuilder $version): ApiVersionBuilder
    {
        $version = $this->configure($version);

        $endpointRegistryClass = $this->generatedEndpointRegistryClass();

        foreach ($endpointRegistryClass::classes() as $endpointSpecification) {
            $version->endpoint($endpointSpecification);
        }

        $schemaRegistryClass = $this->generatedSchemaRegistryClass();

        if ($schemaRegistryClass === null) {
            return $version;
        }

        foreach ($schemaRegistryClass::schemas() as $name => $definition) {
            $version->component('schemas', $name, $definition);
        }

        return $version;
    }

    /**
     * Return the class-string of the generated schema registry, or `null` if none exists.
     *
     * Override this to point to the generated schema registry when the API includes
     * request body schemas extracted from FormRequest classes.
     *
     * @return null|class-string<GeneratedSchemaRegistryInterface>
     */
    protected function generatedSchemaRegistryClass(): ?string
    {
        return null;
    }

    /**
     * Apply manual configuration to the version builder (title, version, servers, security, etc.).
     *
     * Called before endpoints and schemas are registered from the generated registries.
     *
     * @param ApiVersionBuilder $version Fresh builder instance.
     * @return ApiVersionBuilder The configured builder.
     */
    abstract protected function configure(ApiVersionBuilder $version): ApiVersionBuilder;

    /**
     * Return the class-string of the generated endpoint registry.
     *
     * @return class-string<GeneratedEndpointRegistryInterface>
     */
    abstract protected function generatedEndpointRegistryClass(): string;
}
