<?php declare(strict_types=1);

namespace Tests\Fixtures\Specifications;

use Cline\OpenApi\Builders\ApiVersionBuilder;
use Cline\OpenApi\Contracts\ApiVersionSpecificationInterface;
use Cline\OpenApi\Enums\ParameterLocation;
use Cline\OpenApi\OpenApi;

final class TypedSurfaceVersion implements ApiVersionSpecificationInterface
{
    public function describe(ApiVersionBuilder $version): ApiVersionBuilder
    {
        return $version
            ->title('Typed Surface')
            ->version('3.0.0')
            ->securityRequirementObject(
                OpenApi::securityRequirement('bearerAuth'),
            )
            ->schemaComponent(
                'SurfaceUser',
                OpenApi::schema()
                    ->object()
                    ->required('type', 'id')
                    ->property('type', OpenApi::schema()->string()->enum('user'))
                    ->property('id', OpenApi::schema()->string()),
            )
            ->schemaComponent(
                'SurfaceGroup',
                OpenApi::schema()
                    ->allOf(
                        OpenApi::schema()
                            ->object()
                            ->required('type')
                            ->property('type', OpenApi::schema()->string()->enum('group')),
                        OpenApi::schema()
                            ->object()
                            ->required('id')
                            ->property('id', OpenApi::schema()->string()),
                    ),
            )
            ->parameterComponent(
                'TraceId',
                OpenApi::parameter('X-Trace-Id', ParameterLocation::Header)
                    ->description('Trace identifier.')
                    ->schema(
                        OpenApi::schema()->string()->format('uuid'),
                    ),
            )
            ->endpoint(TypedSurfaceEndpoint::class);
    }
}
