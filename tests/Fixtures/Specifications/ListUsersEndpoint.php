<?php declare(strict_types=1);

namespace Tests\Fixtures\Specifications;

use Cline\OpenApi\Builders\EndpointBuilder;
use Cline\OpenApi\Contracts\EndpointSpecificationInterface;
use Cline\OpenApi\OpenApi;

final class ListUsersEndpoint implements EndpointSpecificationInterface
{
    public function describe(EndpointBuilder $endpoint): EndpointBuilder
    {
        return $endpoint
            ->controller('App\\Http\\Controllers\\ListUsersController')
            ->routeName('api.users.index')
            ->requestHandler('App\\Http\\Requests\\ListUsersRequest')
            ->operationId('listUsers')
            ->method('GET')
            ->path('/users')
            ->summary('List users')
            ->description('Returns users in a JSON:API collection document.')
            ->tag('Users')
            ->queryParameter(
                'page[size]',
                OpenApi::schema()
                    ->integer()
                    ->description('Requested page size.')
                    ->example(25),
            )
            ->response(
                '200',
                OpenApi::jsonApi()->collectionResponse(
                    name: 'ListUsersResponse',
                    resourceType: 'users',
                    resourceSchema: OpenApi::ref('User'),
                    description: 'A paginated list of users.',
                    examples: [
                        'default' => [
                            'data' => [
                                [
                                    'type' => 'users',
                                    'id' => 'usr_123',
                                    'attributes' => [
                                        'id' => 'usr_123',
                                        'name' => 'Jane Doe',
                                    ],
                                ],
                            ],
                            'meta' => [
                                'total' => 1,
                            ],
                        ],
                    ],
                ),
            );
    }
}
