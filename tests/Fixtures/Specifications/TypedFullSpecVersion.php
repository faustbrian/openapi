<?php declare(strict_types=1);

namespace Tests\Fixtures\Specifications;

use Cline\OpenApi\Builders\ApiVersionBuilder;
use Cline\OpenApi\Contracts\ApiVersionSpecificationInterface;
use Cline\OpenApi\OpenApi;

final class TypedFullSpecVersion implements ApiVersionSpecificationInterface
{
    public function describe(ApiVersionBuilder $version): ApiVersionBuilder
    {
        return $version
            ->title('Typed Full Spec')
            ->version('2.0.0')
            ->description('Uses first-class typed OpenAPI builders.')
            ->externalDocs(
                OpenApi::externalDocs('Typed platform docs', 'https://example.com/typed-platform'),
            )
            ->tag(
                OpenApi::tag('Typed Users')
                    ->description('Typed user management')
                    ->externalDocs(
                        OpenApi::externalDocs('', 'https://example.com/tags/typed-users'),
                    ),
            )
            ->schemaComponent(
                'TypedUserCreatedEvent',
                OpenApi::schema()
                    ->object()
                    ->required('id')
                    ->property('id', OpenApi::schema()->string()),
            )
            ->requestBodyComponent(
                'CreateTypedUserRequest',
                OpenApi::requestBody()
                    ->required()
                    ->jsonContent(
                        OpenApi::schema()
                            ->object()
                            ->required('name', 'callbackUrl')
                            ->property('name', OpenApi::schema()->string())
                            ->property('callbackUrl', OpenApi::schema()->string()->merge(['format' => 'uri'])),
                    ),
            )
            ->exampleComponent(
                'TypedUserCreatedExample',
                OpenApi::example()
                    ->summary('Typed created user example')
                    ->value(['id' => 'usr_typed_1']),
            )
            ->linkComponent(
                'GetTypedUserById',
                OpenApi::link()
                    ->operationId('getTypedUser')
                    ->parameter('id', '$response.body#/id'),
            )
            ->responseComponent(
                'Accepted',
                OpenApi::response('Accepted'),
            )
            ->responseComponent(
                'TypedUserCreated',
                OpenApi::response('Typed created')
                    ->jsonContent(
                        OpenApi::ref('TypedUserCreatedEvent'),
                        examples: [
                            'default' => ['id' => 'usr_typed_1'],
                        ],
                    )
                    ->linkReference('GetTypedUserById', 'GetTypedUserById'),
            )
            ->webhook(
                'typed-user.deleted',
                'post',
                OpenApi::operation()
                    ->requestBody(
                        OpenApi::requestBody()->jsonContent(
                            OpenApi::ref('TypedUserCreatedEvent'),
                        ),
                    )
                    ->response('200', OpenApi::response('Typed webhook processed')),
            )
            ->endpoint(TypedFullSpecEndpoint::class);
    }
}
