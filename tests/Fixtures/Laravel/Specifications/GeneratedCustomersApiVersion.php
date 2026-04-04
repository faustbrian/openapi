<?php declare(strict_types=1);

namespace Tests\Fixtures\Laravel\Specifications;

use Cline\OpenApi\Builders\ApiVersionBuilder;
use Cline\OpenApi\Laravel\Scaffolding\AbstractGeneratedApiVersionSpecification;
use Tests\Generated\OpenApi\GeneratedOpenApiEndpointRegistry;
use Tests\Generated\OpenApi\GeneratedOpenApiSchemaRegistry;

final class GeneratedCustomersApiVersion extends AbstractGeneratedApiVersionSpecification
{
    protected function configure(ApiVersionBuilder $version): ApiVersionBuilder
    {
        return $version
            ->title('Generated customers')
            ->version('2026.04.04');
    }

    protected function generatedEndpointRegistryClass(): string
    {
        return GeneratedOpenApiEndpointRegistry::class;
    }

    protected function generatedSchemaRegistryClass(): string
    {
        return GeneratedOpenApiSchemaRegistry::class;
    }
}
