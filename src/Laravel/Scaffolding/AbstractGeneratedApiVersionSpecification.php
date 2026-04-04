<?php declare(strict_types=1);

namespace Cline\OpenApi\Laravel\Scaffolding;

use Cline\OpenApi\Builders\ApiVersionBuilder;
use Cline\OpenApi\Contracts\ApiVersionSpecificationInterface;

abstract class AbstractGeneratedApiVersionSpecification implements ApiVersionSpecificationInterface
{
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
     * @return null|class-string<GeneratedSchemaRegistryInterface>
     */
    protected function generatedSchemaRegistryClass(): ?string
    {
        return null;
    }

    abstract protected function configure(ApiVersionBuilder $version): ApiVersionBuilder;

    /**
     * @return class-string<GeneratedEndpointRegistryInterface>
     */
    abstract protected function generatedEndpointRegistryClass(): string;
}
