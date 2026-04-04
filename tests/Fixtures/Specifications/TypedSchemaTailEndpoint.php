<?php declare(strict_types=1);

namespace Tests\Fixtures\Specifications;

use Cline\OpenApi\Builders\EndpointBuilder;
use Cline\OpenApi\Contracts\EndpointSpecificationInterface;
use Cline\OpenApi\Enums\ParameterLocation;
use Cline\OpenApi\OpenApi;

final class TypedSchemaTailEndpoint implements EndpointSpecificationInterface
{
    public function describe(EndpointBuilder $endpoint): EndpointBuilder
    {
        return $endpoint
            ->operationId('showTypedSchemaTail')
            ->method('GET')
            ->path('/typed-schema-tail')
            ->parameterObject(
                OpenApi::parameter('X-Mode', ParameterLocation::Header)
                    ->description('Execution mode.')
                    ->extension('x-parameter', 'tail')
                    ->schema(OpenApi::schema()->string()->enum('strict', 'relaxed')),
            )
            ->response(
                '200',
                OpenApi::response('Typed schema tail response')
                    ->header(
                        'X-Trace',
                        OpenApi::header(OpenApi::schema()->string())
                            ->exampleReference('trace', 'TraceExample')
                            ->extension('x-header', 'tail'),
                    )
                    ->content(
                        'application/json',
                        OpenApi::mediaType()->schema(OpenApi::ref('TypedSchemaTailPayload')),
                    ),
            );
    }
}
