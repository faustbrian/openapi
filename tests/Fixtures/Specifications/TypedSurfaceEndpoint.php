<?php declare(strict_types=1);

namespace Tests\Fixtures\Specifications;

use Cline\OpenApi\Builders\EndpointBuilder;
use Cline\OpenApi\Contracts\EndpointSpecificationInterface;
use Cline\OpenApi\Enums\ParameterLocation;
use Cline\OpenApi\OpenApi;

final class TypedSurfaceEndpoint implements EndpointSpecificationInterface
{
    public function describe(EndpointBuilder $endpoint): EndpointBuilder
    {
        return $endpoint
            ->operationId('showTypedSurface')
            ->method('GET')
            ->path('/typed-surface/{id}')
            ->parameterObject(
                OpenApi::parameter('id', ParameterLocation::Path)
                    ->required()
                    ->description('Typed path identifier.')
                    ->schema(OpenApi::schema()->string()),
            )
            ->parameterReference('TraceId')
            ->response(
                '200',
                OpenApi::response('Typed surface response')
                    ->content(
                        'application/json',
                        OpenApi::mediaType()
                            ->schema(
                                OpenApi::schema()
                                    ->oneOf(
                                        OpenApi::ref('SurfaceUser'),
                                        OpenApi::ref('SurfaceGroup'),
                                    )
                                    ->discriminator('type'),
                            ),
                    ),
            );
    }
}
