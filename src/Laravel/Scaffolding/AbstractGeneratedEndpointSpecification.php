<?php declare(strict_types=1);

namespace Cline\OpenApi\Laravel\Scaffolding;

use Cline\OpenApi\Builders\EndpointBuilder;
use Cline\OpenApi\Contracts\EndpointSpecificationInterface;

/**
 * Base class for scaffold-generated endpoint specification classes.
 *
 * Each concrete subclass produced by {@see RouteEndpointScaffolder} extends this class
 * and implements `definition()` to return a structured array describing the endpoint's
 * route name, controller, operation metadata, parameters, and request schema. The sealed
 * `describe()` method delegates the actual builder configuration to
 * {@see GeneratedEndpointDescriber::describe()}, which translates the definition array
 * into fluent builder calls.
 */
abstract class AbstractGeneratedEndpointSpecification implements EndpointSpecificationInterface
{
    /**
     * Translate the definition array into a configured endpoint builder.
     *
     * @param EndpointBuilder $endpoint Fresh builder instance provided by the generator.
     * @return EndpointBuilder The configured builder.
     */
    final public function describe(EndpointBuilder $endpoint): EndpointBuilder
    {
        return GeneratedEndpointDescriber::describe($endpoint, $this->definition());
    }

    /**
     * Return the definition array that describes this endpoint.
     *
     * Produced by the scaffolder and should not be hand-edited. Use the operation_fragment
     * key within the definition to add operation-level overrides without modifying the
     * generated structure.
     *
     * @return array<string, mixed>
     */
    abstract protected function definition(): array;
}
