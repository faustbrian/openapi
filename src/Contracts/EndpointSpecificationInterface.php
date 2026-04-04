<?php declare(strict_types=1);

namespace Cline\OpenApi\Contracts;

use Cline\OpenApi\Builders\EndpointBuilder;

interface EndpointSpecificationInterface
{
    public function describe(EndpointBuilder $endpoint): EndpointBuilder;
}
