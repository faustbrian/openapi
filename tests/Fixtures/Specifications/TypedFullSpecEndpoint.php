<?php declare(strict_types=1);

namespace Tests\Fixtures\Specifications;

use Cline\OpenApi\Builders\EndpointBuilder;
use Cline\OpenApi\Contracts\EndpointSpecificationInterface;
use Cline\OpenApi\OpenApi;

final class TypedFullSpecEndpoint implements EndpointSpecificationInterface
{
    public function describe(EndpointBuilder $endpoint): EndpointBuilder
    {
        return $endpoint
            ->operationId('createTypedUser')
            ->method('POST')
            ->path('/typed-users')
            ->summary('Create typed user')
            ->deprecated()
            ->externalDocs(
                OpenApi::externalDocs('Typed operation guide', 'https://example.com/docs/typed-create-user'),
            )
            ->requestBodyReference('CreateTypedUserRequest')
            ->callback(
                'userCreated',
                OpenApi::callback()->expression(
                    '{$request.body#/callbackUrl}',
                    'post',
                    OpenApi::operation()
                        ->requestBody(
                            OpenApi::requestBody()
                                ->required()
                                ->jsonContent(
                                    OpenApi::ref('TypedUserCreatedEvent'),
                                ),
                        )
                        ->responseReference('202', 'Accepted'),
                ),
            )
            ->responseReference('201', 'TypedUserCreated')
            ->extension('x-sdk-group', 'typed-users');
    }
}
