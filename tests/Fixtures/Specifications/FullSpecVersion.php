<?php declare(strict_types=1);

namespace Tests\Fixtures\Specifications;

use Cline\OpenApi\Builders\ApiVersionBuilder;
use Cline\OpenApi\Contracts\ApiVersionSpecificationInterface;

final class FullSpecVersion implements ApiVersionSpecificationInterface
{
    public function describe(ApiVersionBuilder $version): ApiVersionBuilder
    {
        return $version
            ->title('Full Spec')
            ->version('1.0.0')
            ->description('Covers arbitrary OpenAPI 3.1 structures.')
            ->component('schemas', 'UserCreatedEvent', [
                'type' => 'object',
                'required' => ['id'],
                'properties' => [
                    'id' => [
                        'type' => 'string',
                    ],
                ],
            ])
            ->component('responses', 'Accepted', [
                'description' => 'Accepted',
            ])
            ->component('responses', 'UserCreated', [
                'description' => 'Created',
                'headers' => [
                    'Location' => [
                        '$ref' => '#/components/headers/LocationHeader',
                    ],
                ],
                'content' => [
                    'application/json' => [
                        'schema' => [
                            '$ref' => '#/components/schemas/UserCreatedEvent',
                        ],
                        'examples' => [
                            'default' => [
                                '$ref' => '#/components/examples/UserCreatedExample',
                            ],
                        ],
                    ],
                ],
                'links' => [
                    'GetUserById' => [
                        '$ref' => '#/components/links/GetUserById',
                    ],
                ],
            ])
            ->component('requestBodies', 'CreateUserRequest', [
                'required' => true,
                'content' => [
                    'application/json' => [
                        'schema' => [
                            'type' => 'object',
                            'required' => ['name', 'callbackUrl'],
                            'properties' => [
                                'name' => ['type' => 'string'],
                                'callbackUrl' => ['type' => 'string', 'format' => 'uri'],
                            ],
                        ],
                    ],
                ],
            ])
            ->component('headers', 'LocationHeader', [
                'required' => true,
                'schema' => [
                    'type' => 'string',
                    'format' => 'uri',
                ],
            ])
            ->component('examples', 'UserCreatedExample', [
                'summary' => 'Created user example',
                'value' => ['id' => 'usr_999'],
            ])
            ->component('links', 'GetUserById', [
                'operationId' => 'getUser',
                'parameters' => [
                    'id' => '$response.body#/id',
                ],
            ])
            ->component('callbacks', 'UserLifecycle', [
                '{$request.query.queryUrl}' => [
                    'post' => [
                        'responses' => [
                            '200' => [
                                'description' => 'ok',
                            ],
                        ],
                    ],
                ],
            ])
            ->merge([
                'jsonSchemaDialect' => 'https://json-schema.org/draft/2020-12/schema',
                'externalDocs' => [
                    'description' => 'Platform docs',
                    'url' => 'https://example.com/platform',
                ],
                'tags' => [
                    [
                        'name' => 'Users',
                        'description' => 'User management',
                        'externalDocs' => [
                            'url' => 'https://example.com/tags/users',
                        ],
                    ],
                ],
                'webhooks' => [
                    'user.deleted' => [
                        'post' => [
                            'requestBody' => [
                                'content' => [
                                    'application/json' => [
                                        'schema' => [
                                            '$ref' => '#/components/schemas/UserCreatedEvent',
                                        ],
                                    ],
                                ],
                            ],
                            'responses' => [
                                '200' => [
                                    'description' => 'Webhook processed',
                                ],
                            ],
                        ],
                    ],
                ],
                'x-origin' => 'test-suite',
            ])
            ->endpoint(FullSpecEndpoint::class);
    }
}
