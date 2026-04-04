<?php declare(strict_types=1);

namespace Tests\Fixtures\Specifications;

use Cline\OpenApi\Builders\EndpointBuilder;
use Cline\OpenApi\Contracts\EndpointSpecificationInterface;
use Cline\OpenApi\OpenApi;

final class TypedXmlDiscriminatorEndpoint implements EndpointSpecificationInterface
{
    public function describe(EndpointBuilder $endpoint): EndpointBuilder
    {
        return $endpoint
            ->operationId('showTypedXmlAnimal')
            ->method('POST')
            ->path('/typed-xml-animals')
            ->requestBody(
                OpenApi::requestBody()
                    ->description('Create an XML animal payload.')
                    ->required()
                    ->extension('x-source', 'typed-request-body')
                    ->content(
                        'application/xml',
                        OpenApi::mediaType()
                            ->schema(OpenApi::ref('TypedAnimal'))
                            ->extension('x-media', 'xml'),
                    ),
            )
            ->response(
                '201',
                OpenApi::response('Typed XML animal created')
                    ->extension('x-response', 'typed-response')
                    ->content(
                        'application/xml',
                        OpenApi::mediaType()->schema(OpenApi::ref('TypedAnimal')),
                    )
                    ->link(
                        'GetTypedAnimal',
                        OpenApi::link()
                            ->operationId('getTypedAnimal')
                            ->description('Follow up by id')
                            ->server(
                                OpenApi::server()->url('https://api.example.com'),
                            )
                            ->extension('x-link', 'typed-link')
                            ->parameter('id', '$response.body#/id'),
                    ),
            );
    }
}
