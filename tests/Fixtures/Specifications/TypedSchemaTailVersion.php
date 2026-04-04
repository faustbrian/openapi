<?php declare(strict_types=1);

namespace Tests\Fixtures\Specifications;

use Cline\OpenApi\Builders\ApiVersionBuilder;
use Cline\OpenApi\Contracts\ApiVersionSpecificationInterface;
use Cline\OpenApi\OpenApi;

final class TypedSchemaTailVersion implements ApiVersionSpecificationInterface
{
    public function describe(ApiVersionBuilder $version): ApiVersionBuilder
    {
        return $version
            ->title('Typed Schema Tail')
            ->version('8.0.0')
            ->exampleComponent(
                'TraceExample',
                OpenApi::example()->value('trc_123'),
            )
            ->schemaComponent(
                'TypedSchemaTailPayload',
                OpenApi::schema()
                    ->object()
                    ->minProperties(1)
                    ->maxProperties(8)
                    ->property(
                        'tuple',
                        OpenApi::schema()
                            ->arrayOf(OpenApi::schema()->string())
                            ->prefixItems(
                                OpenApi::schema()->string()->const('kind'),
                                OpenApi::schema()->integer(),
                            )
                            ->contains(OpenApi::schema()->integer())
                            ->minContains(1)
                            ->maxContains(2)
                            ->unevaluatedItems(false),
                    )
                    ->property(
                        'encoded',
                        OpenApi::schema()
                            ->string()
                            ->contentEncoding('base64')
                            ->contentMediaType('application/json')
                            ->contentSchema(
                                OpenApi::schema()
                                    ->object()
                                    ->property('status', OpenApi::schema()->string())
                                    ->examples(['status' => 'ok']),
                            ),
                    )
                    ->property(
                        'meta',
                        OpenApi::schema()
                            ->object()
                            ->propertyNames(
                                OpenApi::schema()->string()->pattern('^[a-z_]+$'),
                            )
                            ->patternProperty('^x-', OpenApi::schema()->string())
                            ->additionalProperties(false)
                            ->unevaluatedProperties(false),
                    )
                    ->property(
                        'requiresBilling',
                        OpenApi::schema()
                            ->not(OpenApi::schema()->null()),
                    )
                    ->dependentRequired('creditCard', 'billingAddress')
                    ->dependentSchema(
                        'settings',
                        OpenApi::schema()
                            ->object()
                            ->required('timezone')
                            ->property('timezone', OpenApi::schema()->string()),
                    ),
            )
            ->endpoint(TypedSchemaTailEndpoint::class);
    }
}
