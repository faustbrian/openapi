<?php declare(strict_types=1);

namespace Tests\Fixtures\Specifications;

use Cline\OpenApi\Builders\EndpointBuilder;
use Cline\OpenApi\Contracts\EndpointSpecificationInterface;
use Cline\OpenApi\OpenApi;

final class ResourceSchemaEndpoint implements EndpointSpecificationInterface
{
    public function describe(EndpointBuilder $endpoint): EndpointBuilder
    {
        return $endpoint
            ->method('get')
            ->path('/customers')
            ->operationId('listCustomersWithReusableResources')
            ->summary('List customers')
            ->response(
                '200',
                OpenApi::response('Customers returned')
                    ->jsonContent(OpenApi::ref('CustomerCollectionDocument')),
            )
            ->response(
                '206',
                OpenApi::response('Partial customers returned')
                    ->jsonContent(OpenApi::ref('CustomerCollection')),
            )
            ->response(
                '207',
                OpenApi::response('Single customer returned')
                    ->jsonContent(OpenApi::ref('CustomerDocument')),
            );
    }
}
