<?php declare(strict_types=1);

namespace Cline\OpenApi\Laravel\Scaffolding;

use Cline\OpenApi\Builders\EndpointBuilder;
use Cline\OpenApi\Contracts\EndpointSpecificationInterface;

abstract class AbstractGeneratedEndpointSpecification implements EndpointSpecificationInterface
{
    final public function describe(EndpointBuilder $endpoint): EndpointBuilder
    {
        return GeneratedEndpointDescriber::describe($endpoint, $this->definition());
    }

    /**
     * @return array<string, mixed>
     */
    abstract protected function definition(): array;
}
