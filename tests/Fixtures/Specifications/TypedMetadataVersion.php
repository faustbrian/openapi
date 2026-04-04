<?php declare(strict_types=1);

namespace Tests\Fixtures\Specifications;

use Cline\OpenApi\Builders\ApiVersionBuilder;
use Cline\OpenApi\Contracts\ApiVersionSpecificationInterface;
use Cline\OpenApi\Enums\SecuritySchemeType;
use Cline\OpenApi\OpenApi;

final class TypedMetadataVersion implements ApiVersionSpecificationInterface
{
    public function describe(ApiVersionBuilder $version): ApiVersionBuilder
    {
        return $version
            ->infoObject(
                OpenApi::info()
                    ->title('Typed Metadata API')
                    ->version('4.0.0')
                    ->summary('Typed document metadata support.')
                    ->description('Exercises typed info, server, and security builders.')
                    ->termsOfService('https://example.com/terms')
                    ->contact(
                        OpenApi::contact()
                            ->name('Platform Team')
                            ->url('https://example.com/support')
                            ->email('platform@example.com'),
                    )
                    ->license(
                        OpenApi::license()
                            ->name('MIT')
                            ->identifier('MIT'),
                    )
                    ->extension('x-release-train', 'stable'),
            )
            ->serverObject(
                OpenApi::server()
                    ->url('https://{region}.example.com/{basePath}')
                    ->description('Regional API server')
                    ->variable(
                        'region',
                        OpenApi::serverVariable()
                            ->default('eu')
                            ->enum('eu', 'us')
                            ->description('Region slug'),
                    )
                    ->variable(
                        'basePath',
                        OpenApi::serverVariable()
                            ->default('api'),
                    ),
            )
            ->securityScheme(
                'oauth',
                OpenApi::securityScheme(SecuritySchemeType::OAuth2)
                    ->description('OAuth2 client credentials')
                    ->flows(
                        OpenApi::oauthFlows()->clientCredentials(
                            OpenApi::oauthFlow()
                                ->tokenUrl('https://example.com/oauth/token')
                                ->refreshUrl('https://example.com/oauth/refresh')
                                ->scope('users:write', 'Create users'),
                        ),
                    ),
            )
            ->securityScheme(
                'oidc',
                OpenApi::securityScheme(SecuritySchemeType::OpenIdConnect)
                    ->description('OpenID Connect discovery')
                    ->openIdConnectUrl('https://example.com/.well-known/openid-configuration'),
            )
            ->securityScheme(
                'tenantKey',
                OpenApi::securityScheme(SecuritySchemeType::ApiKey)
                    ->description('Tenant API key header')
                    ->name('X-Tenant-Key')
                    ->in('header'),
            )
            ->schemaComponent(
                'TypedMetadataUser',
                OpenApi::schema()
                    ->object()
                    ->required('id')
                    ->property('id', OpenApi::schema()->string()),
            )
            ->exampleComponent(
                'TypedMetadataUserExample',
                OpenApi::example()
                    ->summary('Created metadata user')
                    ->value(['id' => 'usr_meta_123']),
            )
            ->endpoint(TypedMetadataEndpoint::class);
    }
}
