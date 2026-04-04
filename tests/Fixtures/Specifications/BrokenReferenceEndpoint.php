<?php declare(strict_types=1);

namespace Tests\Fixtures\Specifications;

use Cline\OpenApi\Builders\EndpointBuilder;
use Cline\OpenApi\Contracts\EndpointSpecificationInterface;
use Cline\OpenApi\OpenApi;

final class BrokenReferenceEndpoint implements EndpointSpecificationInterface
{
    public function describe(EndpointBuilder $endpoint): EndpointBuilder
    {
        return $endpoint
            ->operationId('brokenReference')
            ->method('GET')
            ->path('/broken')
            ->response(
                '200',
                OpenApi::response('Broken response')
                    ->jsonContent(OpenApi::ref('MissingSchema')),
            );
    }
}
