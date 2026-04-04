<?php declare(strict_types=1);

namespace Tests\Generated\OpenApi;

use Cline\OpenApi\Contracts\EndpointSpecificationInterface;
use Cline\OpenApi\Laravel\Scaffolding\GeneratedEndpointRegistryInterface;
use Tests\Generated\OpenApi\Endpoints\ApiCustomersCreateOpenApiEndpointSpecification;
use Tests\Generated\OpenApi\Endpoints\ApiCustomersListOpenApiEndpointSpecification;

final class GeneratedOpenApiEndpointRegistry implements GeneratedEndpointRegistryInterface
{
    /**
     * @return list<class-string<EndpointSpecificationInterface>>
     */
    public static function classes(): array
    {
        return [
            ApiCustomersCreateOpenApiEndpointSpecification::class,
            ApiCustomersListOpenApiEndpointSpecification::class,
        ];
    }
}
