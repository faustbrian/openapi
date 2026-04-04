<?php declare(strict_types=1);

namespace Cline\OpenApi\Laravel\Scaffolding;

use Cline\OpenApi\Contracts\EndpointSpecificationInterface;

interface GeneratedEndpointRegistryInterface
{
    /**
     * @return list<class-string<EndpointSpecificationInterface>>
     */
    public static function classes(): array;
}
