<?php declare(strict_types=1);

namespace Tests\Fixtures\Specifications;

use Cline\OpenApi\Builders\EndpointBuilder;
use Cline\OpenApi\Contracts\EndpointSpecificationInterface;
use Cline\OpenApi\Enums\ParameterLocation;
use Cline\OpenApi\OpenApi;

final class TypedMetadataEndpoint implements EndpointSpecificationInterface
{
    public function describe(EndpointBuilder $endpoint): EndpointBuilder
    {
        return $endpoint
            ->operationId('createTypedMetadataUser')
            ->method('POST')
            ->path('/typed-metadata/users')
            ->parameterObject(
                OpenApi::parameter('filter', ParameterLocation::Query)
                    ->description('Structured filter payload.')
                    ->allowReserved()
                    ->style('deepObject')
                    ->explode()
                    ->content(
                        'application/json',
                        OpenApi::mediaType()
                            ->schema(
                                OpenApi::schema()
                                    ->object()
                                    ->property('status', OpenApi::schema()->string())
                                    ->property('team', OpenApi::schema()->string()),
                            )
                            ->example(['status' => 'active']),
                    ),
            )
            ->requestBody(
                OpenApi::requestBody()
                    ->required()
                    ->description('Multipart user creation payload.')
                    ->content(
                        'multipart/form-data',
                        OpenApi::mediaType()
                            ->schema(
                                OpenApi::schema()
                                    ->object()
                                    ->required('avatar')
                                    ->property('avatar', OpenApi::schema()->string()->format('binary'))
                                    ->property('profile', OpenApi::schema()->string()),
                            )
                            ->encoding(
                                'profile',
                                OpenApi::encoding()
                                    ->contentType('application/json')
                                    ->explode(false),
                            ),
                    ),
            )
            ->response(
                '201',
                OpenApi::response('Typed metadata user created')
                    ->header(
                        'X-RateLimit-Remaining',
                        OpenApi::header(
                            OpenApi::schema()->integer(),
                        )
                            ->description('Remaining request budget.')
                            ->example(99),
                    )
                    ->content(
                        'application/json',
                        OpenApi::mediaType()
                            ->schema(OpenApi::ref('TypedMetadataUser'))
                            ->exampleReference('created', 'TypedMetadataUserExample'),
                    ),
            );
    }
}
