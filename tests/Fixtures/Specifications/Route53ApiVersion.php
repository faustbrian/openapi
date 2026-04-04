<?php declare(strict_types=1);

namespace Tests\Fixtures\Specifications;

use Cline\OpenApi\Builders\ApiVersionBuilder;
use Cline\OpenApi\Contracts\ApiVersionSpecificationInterface;
use Cline\OpenApi\Enums\SecuritySchemeType;
use Cline\OpenApi\OpenApi;

final class Route53ApiVersion implements ApiVersionSpecificationInterface
{
    public function describe(ApiVersionBuilder $version): ApiVersionBuilder
    {
        return $version
            ->title('Route53 API')
            ->version('2024-10')
            ->description('Explicit contract-first API document.')
            ->server('/api', 'Primary API server')
            ->header(
                'Route53-Version',
                OpenApi::header(
                    OpenApi::schema()
                        ->string()
                        ->description('Pinned API version header.')
                        ->example('2024-10'),
                )->required(),
            )
            ->securityScheme(
                'bearerAuth',
                OpenApi::securityScheme(SecuritySchemeType::Http)
                    ->scheme('bearer')
                    ->bearerFormat('Token'),
            )
            ->securityRequirement('bearerAuth')
            ->schema(UserSchema::class)
            ->endpoint(ListUsersEndpoint::class);
    }
}
