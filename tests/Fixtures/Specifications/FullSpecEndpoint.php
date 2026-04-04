<?php declare(strict_types=1);

namespace Tests\Fixtures\Specifications;

use Cline\OpenApi\Builders\EndpointBuilder;
use Cline\OpenApi\Contracts\EndpointSpecificationInterface;

final class FullSpecEndpoint implements EndpointSpecificationInterface
{
    public function describe(EndpointBuilder $endpoint): EndpointBuilder
    {
        return $endpoint
            ->operationId('createUser')
            ->method('POST')
            ->path('/users')
            ->summary('Create user')
            ->merge([
                'deprecated' => true,
                'externalDocs' => [
                    'description' => 'Operation guide',
                    'url' => 'https://example.com/docs/create-user',
                ],
                'requestBody' => [
                    '$ref' => '#/components/requestBodies/CreateUserRequest',
                ],
                'callbacks' => [
                    'userCreated' => [
                        '{$request.body#/callbackUrl}' => [
                            'post' => [
                                'requestBody' => [
                                    'required' => true,
                                    'content' => [
                                        'application/json' => [
                                            'schema' => [
                                                '$ref' => '#/components/schemas/UserCreatedEvent',
                                            ],
                                        ],
                                    ],
                                ],
                                'responses' => [
                                    '202' => [
                                        '$ref' => '#/components/responses/Accepted',
                                    ],
                                ],
                            ],
                        ],
                    ],
                ],
                'responses' => [
                    '201' => [
                        '$ref' => '#/components/responses/UserCreated',
                    ],
                ],
                'x-sdk-group' => 'users',
            ]);
    }
}
