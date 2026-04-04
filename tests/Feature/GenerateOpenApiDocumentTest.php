<?php declare(strict_types=1);

use Cline\OpenApi\Builders\ApiVersionBuilder;
use Cline\OpenApi\Builders\EndpointBuilder;
use Cline\OpenApi\Contracts\ApiVersionSpecificationInterface;
use Cline\OpenApi\Contracts\EndpointSpecificationInterface;
use Cline\OpenApi\Document;
use Cline\OpenApi\Enums\ParameterLocation;
use Cline\OpenApi\Exceptions\DuplicateOperationIdException;
use Cline\OpenApi\Exceptions\InvalidOpenApiDocumentException;
use Cline\OpenApi\Exceptions\UnresolvedReferenceException;
use Cline\OpenApi\OpenApi;
use Tests\Fixtures\Specifications\BrokenReferenceVersion;
use Tests\Fixtures\Specifications\DuplicateOperationIdVersion;
use Tests\Fixtures\Specifications\FullSpecVersion;
use Tests\Fixtures\Specifications\ResourceSchemaVersion;
use Tests\Fixtures\Specifications\Route53ApiVersion;
use Tests\Fixtures\Specifications\TypedFullSpecVersion;
use Tests\Fixtures\Specifications\TypedMetadataVersion;
use Tests\Fixtures\Specifications\TypedPathItemsVersion;
use Tests\Fixtures\Specifications\TypedSchemaTailVersion;
use Tests\Fixtures\Specifications\TypedSchemaVocabularyVersion;
use Tests\Fixtures\Specifications\TypedSurfaceVersion;
use Tests\Fixtures\Specifications\TypedXmlDiscriminatorVersion;

describe('document generation', function (): void {
    it('builds a standalone openapi document from explicit specification classes', function (): void {
        $document = OpenApi::generator()->generate(Route53ApiVersion::class);

        /** @var array<string, mixed> $documentArray */
        $documentArray = $document->toArray();

        expect($documentArray)->toMatchArray([
            'openapi' => '3.1.0',
            'info' => [
                'title' => 'Route53 API',
                'version' => '2024-10',
                'description' => 'Explicit contract-first API document.',
            ],
            'servers' => [
                [
                    'url' => '/api',
                    'description' => 'Primary API server',
                ],
            ],
            'paths' => [
                '/users' => [
                    'get' => [
                        'operationId' => 'listUsers',
                        'summary' => 'List users',
                        'description' => 'Returns users in a JSON:API collection document.',
                        'tags' => ['Users'],
                        'parameters' => [
                            [
                                'name' => 'page[size]',
                                'in' => 'query',
                                'description' => 'Requested page size.',
                                'required' => false,
                                'schema' => [
                                    'type' => 'integer',
                                    'example' => 25,
                                ],
                            ],
                        ],
                        'responses' => [
                            '200' => [
                                'description' => 'A paginated list of users.',
                                'content' => [
                                    'application/vnd.api+json' => [
                                        'schema' => [
                                            '$ref' => '#/components/schemas/ListUsersResponse',
                                        ],
                                        'examples' => [
                                            'default' => [
                                                'value' => [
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
                                        ],
                                    ],
                                ],
                            ],
                        ],
                        'security' => [
                            [
                                'bearerAuth' => [],
                            ],
                        ],
                        'x-controller' => 'App\\Http\\Controllers\\ListUsersController',
                        'x-route-name' => 'api.users.index',
                        'x-request-handler' => 'App\\Http\\Requests\\ListUsersRequest',
                    ],
                ],
            ],
        ]);

        $components = $documentArray['components'] ?? [];
        $schemas = is_array($components) && is_array($components['schemas'] ?? null)
            ? $components['schemas']
            : [];

        expect($schemas)->toHaveKeys([
            'User',
            'ListUsersResponse',
            'JsonApiResource_users',
        ]);
    });

    it('serializes documents to pretty printed json', function (): void {
        $json = OpenApi::generator()->generate(Route53ApiVersion::class)->toJson();

        expect($json)->toContain('"openapi": "3.1.0"');
        expect($json)->toContain('"Route53 API"');
    });

    it('supports external refs and common API helper builders', function (): void {
        $version = new class() implements ApiVersionSpecificationInterface
        {
            public function describe(ApiVersionBuilder $version): ApiVersionBuilder
            {
                $articleIdentifier = OpenApi::relationships()->resourceIdentifier('articles');
                $relationshipSchema = OpenApi::relationships()->toMany($articleIdentifier);
                $pagination = OpenApi::pagination();

                $endpoint = new class() implements EndpointSpecificationInterface
                {
                    public function describe(EndpointBuilder $endpoint): EndpointBuilder
                    {
                        $pagination = OpenApi::pagination();
                        $queryParameters = OpenApi::queryParameters();

                        return $endpoint
                            ->method('get')
                            ->path('/articles/{article}/relationships/comments')
                            ->operationId('listArticleCommentsRelationship')
                            ->parameterObject(
                                OpenApi::parameter('article', ParameterLocation::Path)
                                    ->schema(OpenApi::schema()->string()),
                            )
                            ->parameterObject($queryParameters->include(['author', 'comments']))
                            ->parameterObject($queryParameters->sort(['createdAt', 'title']))
                            ->parameterObject(
                                $queryParameters->filter(
                                    OpenApi::schema()
                                        ->object()
                                        ->property('status', OpenApi::schema()->string())
                                        ->property('author', OpenApi::schema()->string()),
                                ),
                            )
                            ->parameterObject($pagination->pageNumberParameter())
                            ->parameterObject($pagination->pageSizeParameter(maximum: 100))
                            ->response(
                                '200',
                                OpenApi::response('Relationship collection')
                                    ->jsonContent(
                                        OpenApi::reference(
                                            'https://example.com/schemas/articles.json#/ArticleCommentRelationshipDocument',
                                        ),
                                    ),
                            );
                    }
                };

                return $version
                    ->title('Common API Patterns')
                    ->version('1.0.0')
                    ->schemaComponent('ArticleCommentRelationship', $relationshipSchema)
                    ->schemaComponent('PaginationLinks', $pagination->linksSchema())
                    ->schemaComponent('PaginationMeta', $pagination->metaSchema())
                    ->endpoint($endpoint);
            }
        };

        $document = OpenApi::generator()->generate($version)->toArray();
        $components = is_array($document['components'] ?? null) ? $document['components'] : [];
        $schemas = is_array($components['schemas'] ?? null) ? $components['schemas'] : [];
        $paths = is_array($document['paths'] ?? null) ? $document['paths'] : [];
        $relationshipPath = is_array($paths['/articles/{article}/relationships/comments'] ?? null)
            ? $paths['/articles/{article}/relationships/comments']
            : [];
        $getOperation = is_array($relationshipPath['get'] ?? null) ? $relationshipPath['get'] : [];
        $parameters = is_array($getOperation['parameters'] ?? null) ? $getOperation['parameters'] : [];
        $responses = is_array($getOperation['responses'] ?? null) ? $getOperation['responses'] : [];
        $response200 = is_array($responses['200'] ?? null) ? $responses['200'] : [];
        $response200Content = is_array($response200['content'] ?? null) ? $response200['content'] : [];
        $response200Json = is_array($response200Content['application/json'] ?? null)
            ? $response200Content['application/json']
            : [];
        $filterParameter = is_array($parameters[3] ?? null) ? $parameters[3] : [];
        $filterContent = is_array($filterParameter['content'] ?? null) ? $filterParameter['content'] : [];
        $filterJson = is_array($filterContent['application/json'] ?? null) ? $filterContent['application/json'] : [];
        $paginationLinks = is_array($schemas['PaginationLinks'] ?? null) ? $schemas['PaginationLinks'] : [];
        $paginationLinksProperties = is_array($paginationLinks['properties'] ?? null) ? $paginationLinks['properties'] : [];
        $paginationLinksFirst = is_array($paginationLinksProperties['first'] ?? null) ? $paginationLinksProperties['first'] : [];
        $paginationMeta = is_array($schemas['PaginationMeta'] ?? null) ? $schemas['PaginationMeta'] : [];
        $paginationMetaProperties = is_array($paginationMeta['properties'] ?? null) ? $paginationMeta['properties'] : [];
        $paginationMetaCurrentPage = is_array($paginationMetaProperties['currentPage'] ?? null)
            ? $paginationMetaProperties['currentPage']
            : [];
        $relationship = is_array($schemas['ArticleCommentRelationship'] ?? null) ? $schemas['ArticleCommentRelationship'] : [];

        expect($response200Json['schema'] ?? null)->toBe([
            '$ref' => 'https://example.com/schemas/articles.json#/ArticleCommentRelationshipDocument',
        ]);

        expect($parameters[1] ?? null)->toMatchArray([
            'name' => 'include',
            'in' => 'query',
        ]);

        expect($parameters[2] ?? null)->toMatchArray([
            'name' => 'sort',
            'in' => 'query',
        ]);

        expect($filterParameter)->toMatchArray([
            'name' => 'filter',
            'in' => 'query',
        ]);

        expect($filterJson['schema'] ?? null)->toMatchArray([
            'type' => 'object',
        ]);

        expect($paginationLinks)->toMatchArray([
            'type' => 'object',
        ]);
        expect($paginationLinksFirst)->toMatchArray([
            'type' => ['string', 'null'],
            'format' => 'uri',
        ]);

        expect($paginationMeta)->toMatchArray([
            'type' => 'object',
        ]);
        expect($paginationMetaCurrentPage)->toMatchArray([
            'type' => 'integer',
            'minimum' => 1,
        ]);

        expect($relationship)->toMatchArray([
            'type' => 'object',
            'required' => ['data'],
        ]);
    });

    it('registers reusable model resource schemas as first-class components', function (): void {
        $document = OpenApi::generator()->generate(ResourceSchemaVersion::class)->toArray();
        $components = is_array($document['components'] ?? null) ? $document['components'] : [];
        $schemas = is_array($components['schemas'] ?? null) ? $components['schemas'] : [];
        $paths = is_array($document['paths'] ?? null) ? $document['paths'] : [];
        $customersPath = is_array($paths['/customers'] ?? null) ? $paths['/customers'] : [];
        $getOperation = is_array($customersPath['get'] ?? null) ? $customersPath['get'] : [];
        $responses = is_array($getOperation['responses'] ?? null) ? $getOperation['responses'] : [];
        $customerResource = is_array($schemas['CustomerResource'] ?? null) ? $schemas['CustomerResource'] : [];
        $customerResourceProperties = is_array($customerResource['properties'] ?? null) ? $customerResource['properties'] : [];
        $customerDocument = is_array($schemas['CustomerDocument'] ?? null) ? $schemas['CustomerDocument'] : [];
        $customerDocumentProperties = is_array($customerDocument['properties'] ?? null) ? $customerDocument['properties'] : [];
        $customerCollectionDocument = is_array($schemas['CustomerCollectionDocument'] ?? null)
            ? $schemas['CustomerCollectionDocument']
            : [];
        $customerCollectionDocumentProperties = is_array($customerCollectionDocument['properties'] ?? null)
            ? $customerCollectionDocument['properties']
            : [];
        $response200 = is_array($responses['200'] ?? null) ? $responses['200'] : [];
        $response200Content = is_array($response200['content'] ?? null) ? $response200['content'] : [];
        $response200Json = is_array($response200Content['application/json'] ?? null)
            ? $response200Content['application/json']
            : [];
        $response206 = is_array($responses['206'] ?? null) ? $responses['206'] : [];
        $response206Content = is_array($response206['content'] ?? null) ? $response206['content'] : [];
        $response206Json = is_array($response206Content['application/json'] ?? null)
            ? $response206Content['application/json']
            : [];
        $response207 = is_array($responses['207'] ?? null) ? $responses['207'] : [];
        $response207Content = is_array($response207['content'] ?? null) ? $response207['content'] : [];
        $response207Json = is_array($response207Content['application/json'] ?? null)
            ? $response207Content['application/json']
            : [];

        expect($schemas)->toHaveKeys([
            'Customer',
            'CustomerCollection',
            'CustomerResource',
            'CustomerDocument',
            'CustomerCollectionDocument',
        ]);

        expect($schemas['Customer'] ?? null)->toMatchArray([
            'type' => 'object',
            'required' => ['id', 'name', 'email'],
        ]);

        expect($schemas['CustomerCollection'] ?? null)->toMatchArray([
            'type' => 'array',
            'items' => [
                '$ref' => '#/components/schemas/Customer',
            ],
        ]);

        expect($customerResource)->toMatchArray([
            'type' => 'object',
            'required' => ['type', 'id', 'attributes'],
        ]);
        expect($customerResourceProperties['attributes'] ?? null)->toBe([
            '$ref' => '#/components/schemas/Customer',
        ]);

        expect($customerDocument)->toMatchArray([
            'type' => 'object',
            'required' => ['data', 'meta'],
        ]);
        expect($customerDocumentProperties['data'] ?? null)->toBe([
            '$ref' => '#/components/schemas/CustomerResource',
        ]);

        expect($customerCollectionDocument)->toMatchArray([
            'type' => 'object',
            'required' => ['data', 'meta'],
        ]);
        expect($customerCollectionDocumentProperties['data'] ?? null)->toBe([
            'type' => 'array',
            'items' => [
                '$ref' => '#/components/schemas/CustomerResource',
            ],
        ]);

        expect($response200Json['schema'] ?? null)->toBe([
            '$ref' => '#/components/schemas/CustomerCollectionDocument',
        ]);
        expect($response206Json['schema'] ?? null)->toBe([
            '$ref' => '#/components/schemas/CustomerCollection',
        ]);
        expect($response207Json['schema'] ?? null)->toBe([
            '$ref' => '#/components/schemas/CustomerDocument',
        ]);
    });

    it('preserves arbitrary full-spec openapi structures through merge hooks', function (): void {
        $document = OpenApi::generator()->generate(FullSpecVersion::class)->toArray();
        $paths = is_array($document['paths'] ?? null) ? $document['paths'] : [];
        $userPath = is_array($paths['/users'] ?? null) ? $paths['/users'] : [];
        $postOperation = is_array($userPath['post'] ?? null) ? $userPath['post'] : [];

        expect($document)->toMatchArray([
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
        ]);

        expect($postOperation)->toMatchArray([
            'operationId' => 'createUser',
            'summary' => 'Create user',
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

        $components = $document['components'] ?? [];
        $responses = is_array($components) && is_array($components['responses'] ?? null)
            ? $components['responses']
            : [];
        $requestBodies = is_array($components) && is_array($components['requestBodies'] ?? null)
            ? $components['requestBodies']
            : [];
        $headers = is_array($components) && is_array($components['headers'] ?? null)
            ? $components['headers']
            : [];
        $examples = is_array($components) && is_array($components['examples'] ?? null)
            ? $components['examples']
            : [];
        $links = is_array($components) && is_array($components['links'] ?? null)
            ? $components['links']
            : [];
        $callbacks = is_array($components) && is_array($components['callbacks'] ?? null)
            ? $components['callbacks']
            : [];

        expect($responses)->toMatchArray([
            'Accepted' => [
                'description' => 'Accepted',
            ],
        ]);

        $userCreatedResponse = is_array($responses['UserCreated'] ?? null)
            ? $responses['UserCreated']
            : [];

        expect($userCreatedResponse)->toMatchArray([
            'links' => [
                'GetUserById' => [
                    '$ref' => '#/components/links/GetUserById',
                ],
            ],
        ]);

        $createUserRequest = is_array($requestBodies['CreateUserRequest'] ?? null)
            ? $requestBodies['CreateUserRequest']
            : [];
        $locationHeader = is_array($headers['LocationHeader'] ?? null)
            ? $headers['LocationHeader']
            : [];
        $userCreatedExample = is_array($examples['UserCreatedExample'] ?? null)
            ? $examples['UserCreatedExample']
            : [];
        $getUserByIdLink = is_array($links['GetUserById'] ?? null)
            ? $links['GetUserById']
            : [];
        $userLifecycleCallback = is_array($callbacks['UserLifecycle'] ?? null)
            ? $callbacks['UserLifecycle']
            : [];

        expect($createUserRequest)->toMatchArray([
            'required' => true,
        ]);

        expect($locationHeader)->toMatchArray([
            'required' => true,
        ]);

        expect($userCreatedExample)->toMatchArray([
            'summary' => 'Created user example',
        ]);

        expect($getUserByIdLink)->toMatchArray([
            'operationId' => 'getUser',
        ]);

        expect($userLifecycleCallback)->toMatchArray([
            '{$request.query.queryUrl}' => [
                'post' => [
                    'responses' => [
                        '200' => [
                            'description' => 'ok',
                        ],
                    ],
                ],
            ],
        ]);
    });

    it('supports first-class builders for advanced openapi structures', function (): void {
        $document = OpenApi::generator()->generate(TypedFullSpecVersion::class)->toArray();
        $typedPaths = is_array($document['paths'] ?? null) ? $document['paths'] : [];
        $typedUsersPath = is_array($typedPaths['/typed-users'] ?? null) ? $typedPaths['/typed-users'] : [];
        $typedPostOperation = is_array($typedUsersPath['post'] ?? null) ? $typedUsersPath['post'] : [];
        $typedWebhooks = is_array($document['webhooks'] ?? null) ? $document['webhooks'] : [];
        $typedDeletedWebhook = is_array($typedWebhooks['typed-user.deleted'] ?? null)
            ? $typedWebhooks['typed-user.deleted']
            : [];
        $typedComponents = is_array($document['components'] ?? null) ? $document['components'] : [];
        $typedSchemas = is_array($typedComponents['schemas'] ?? null) ? $typedComponents['schemas'] : [];
        $typedRequestBodies = is_array($typedComponents['requestBodies'] ?? null) ? $typedComponents['requestBodies'] : [];
        $typedExamples = is_array($typedComponents['examples'] ?? null) ? $typedComponents['examples'] : [];
        $typedLinks = is_array($typedComponents['links'] ?? null) ? $typedComponents['links'] : [];
        $typedResponses = is_array($typedComponents['responses'] ?? null) ? $typedComponents['responses'] : [];

        expect($document)->toMatchArray([
            'externalDocs' => [
                'description' => 'Typed platform docs',
                'url' => 'https://example.com/typed-platform',
            ],
            'tags' => [
                [
                    'name' => 'Typed Users',
                    'description' => 'Typed user management',
                    'externalDocs' => [
                        'url' => 'https://example.com/tags/typed-users',
                    ],
                ],
            ],
        ]);

        $typedDeletedWebhookPost = is_array($typedDeletedWebhook['post'] ?? null)
            ? $typedDeletedWebhook['post']
            : [];

        expect($typedDeletedWebhookPost)->toMatchArray([
            'responses' => [
                '200' => [
                    'description' => 'Typed webhook processed',
                ],
            ],
        ]);

        expect($typedPostOperation)->toMatchArray([
            'operationId' => 'createTypedUser',
            'deprecated' => true,
            'requestBody' => [
                '$ref' => '#/components/requestBodies/CreateTypedUserRequest',
            ],
            'responses' => [
                '201' => [
                    '$ref' => '#/components/responses/TypedUserCreated',
                ],
            ],
            'x-sdk-group' => 'typed-users',
        ]);

        $typedUserCreatedEvent = is_array($typedSchemas['TypedUserCreatedEvent'] ?? null)
            ? $typedSchemas['TypedUserCreatedEvent']
            : [];
        $typedCreateUserRequest = is_array($typedRequestBodies['CreateTypedUserRequest'] ?? null)
            ? $typedRequestBodies['CreateTypedUserRequest']
            : [];
        $typedCreatedExample = is_array($typedExamples['TypedUserCreatedExample'] ?? null)
            ? $typedExamples['TypedUserCreatedExample']
            : [];
        $typedGetUserLink = is_array($typedLinks['GetTypedUserById'] ?? null)
            ? $typedLinks['GetTypedUserById']
            : [];

        expect($typedUserCreatedEvent)->toMatchArray([
            'type' => 'object',
        ]);

        expect($typedCreateUserRequest)->toMatchArray([
            'required' => true,
        ]);

        expect($typedCreatedExample)->toMatchArray([
            'summary' => 'Typed created user example',
        ]);

        expect($typedGetUserLink)->toMatchArray([
            'operationId' => 'getTypedUser',
        ]);

        $typedUserCreatedResponse = is_array($typedResponses['TypedUserCreated'] ?? null)
            ? $typedResponses['TypedUserCreated']
            : [];

        expect($typedUserCreatedResponse)->toMatchArray([
            'links' => [
                'GetTypedUserById' => [
                    '$ref' => '#/components/links/GetTypedUserById',
                ],
            ],
        ]);
    });

    it('supports typed parameters media types and schema composition helpers', function (): void {
        $document = OpenApi::generator()->generate(TypedSurfaceVersion::class)->toArray();
        $surfacePaths = is_array($document['paths'] ?? null) ? $document['paths'] : [];
        $surfacePath = is_array($surfacePaths['/typed-surface/{id}'] ?? null)
            ? $surfacePaths['/typed-surface/{id}']
            : [];
        $surfaceGet = is_array($surfacePath['get'] ?? null) ? $surfacePath['get'] : [];
        $components = is_array($document['components'] ?? null) ? $document['components'] : [];
        $parameters = is_array($components['parameters'] ?? null) ? $components['parameters'] : [];
        $schemas = is_array($components['schemas'] ?? null) ? $components['schemas'] : [];

        expect($document)->toMatchArray([
            'security' => [
                [
                    'bearerAuth' => [],
                ],
            ],
        ]);

        expect($surfaceGet)->toMatchArray([
            'parameters' => [
                [
                    'name' => 'id',
                    'in' => 'path',
                    'required' => true,
                    'description' => 'Typed path identifier.',
                    'schema' => [
                        'type' => 'string',
                    ],
                ],
                [
                    '$ref' => '#/components/parameters/TraceId',
                ],
            ],
        ]);

        $surfaceResponses = is_array($surfaceGet['responses'] ?? null) ? $surfaceGet['responses'] : [];
        $surfaceResponse200 = is_array($surfaceResponses['200'] ?? null) ? $surfaceResponses['200'] : [];

        expect($surfaceResponse200)->toMatchArray([
            'content' => [
                'application/json' => [
                    'schema' => [
                        'oneOf' => [
                            ['$ref' => '#/components/schemas/SurfaceUser'],
                            ['$ref' => '#/components/schemas/SurfaceGroup'],
                        ],
                        'discriminator' => [
                            'propertyName' => 'type',
                        ],
                    ],
                ],
            ],
        ]);

        $traceId = is_array($parameters['TraceId'] ?? null) ? $parameters['TraceId'] : [];

        expect($traceId)->toMatchArray([
            'name' => 'X-Trace-Id',
            'in' => 'header',
            'description' => 'Trace identifier.',
            'schema' => [
                'type' => 'string',
                'format' => 'uuid',
            ],
        ]);

        $surfaceUser = is_array($schemas['SurfaceUser'] ?? null) ? $schemas['SurfaceUser'] : [];
        $surfaceGroup = is_array($schemas['SurfaceGroup'] ?? null) ? $schemas['SurfaceGroup'] : [];

        expect($surfaceUser)->toMatchArray([
            'type' => 'object',
        ]);

        $surfaceGroupAllOf = is_array($surfaceGroup['allOf'] ?? null) ? $surfaceGroup['allOf'] : [];
        $surfaceGroupLeft = is_array($surfaceGroupAllOf[0] ?? null) ? $surfaceGroupAllOf[0] : [];
        $surfaceGroupRight = is_array($surfaceGroupAllOf[1] ?? null) ? $surfaceGroupAllOf[1] : [];

        expect($surfaceGroupLeft)->toMatchArray([
            'type' => 'object',
        ]);

        expect($surfaceGroupRight)->toMatchArray([
            'type' => 'object',
        ]);
    });

    it('supports typed info servers security schemes and media encodings', function (): void {
        $document = OpenApi::generator()->generate(TypedMetadataVersion::class)->toArray();
        $info = is_array($document['info'] ?? null) ? $document['info'] : [];
        $servers = is_array($document['servers'] ?? null) ? $document['servers'] : [];
        $components = is_array($document['components'] ?? null) ? $document['components'] : [];
        $securitySchemes = is_array($components['securitySchemes'] ?? null)
            ? $components['securitySchemes']
            : [];
        $paths = is_array($document['paths'] ?? null) ? $document['paths'] : [];
        $typedMetadataPath = is_array($paths['/typed-metadata/users'] ?? null)
            ? $paths['/typed-metadata/users']
            : [];
        $typedMetadataPost = is_array($typedMetadataPath['post'] ?? null) ? $typedMetadataPath['post'] : [];

        expect($info)->toMatchArray([
            'title' => 'Typed Metadata API',
            'version' => '4.0.0',
            'summary' => 'Typed document metadata support.',
            'termsOfService' => 'https://example.com/terms',
            'x-release-train' => 'stable',
        ]);

        $contact = is_array($info['contact'] ?? null) ? $info['contact'] : [];
        $license = is_array($info['license'] ?? null) ? $info['license'] : [];

        expect($contact)->toMatchArray([
            'name' => 'Platform Team',
            'email' => 'platform@example.com',
        ]);

        expect($license)->toMatchArray([
            'name' => 'MIT',
            'identifier' => 'MIT',
        ]);

        $server = is_array($servers[0] ?? null) ? $servers[0] : [];
        $serverVariables = is_array($server['variables'] ?? null) ? $server['variables'] : [];
        $regionVariable = is_array($serverVariables['region'] ?? null) ? $serverVariables['region'] : [];
        $basePathVariable = is_array($serverVariables['basePath'] ?? null) ? $serverVariables['basePath'] : [];

        expect($server)->toMatchArray([
            'url' => 'https://{region}.example.com/{basePath}',
        ]);

        expect($regionVariable)->toMatchArray([
            'default' => 'eu',
            'enum' => ['eu', 'us'],
        ]);

        expect($basePathVariable)->toMatchArray([
            'default' => 'api',
        ]);

        $oauth = is_array($securitySchemes['oauth'] ?? null) ? $securitySchemes['oauth'] : [];
        $oidc = is_array($securitySchemes['oidc'] ?? null) ? $securitySchemes['oidc'] : [];
        $tenantKey = is_array($securitySchemes['tenantKey'] ?? null) ? $securitySchemes['tenantKey'] : [];

        expect($oauth)->toMatchArray([
            'type' => 'oauth2',
            'flows' => [
                'clientCredentials' => [
                    'tokenUrl' => 'https://example.com/oauth/token',
                    'refreshUrl' => 'https://example.com/oauth/refresh',
                    'scopes' => [
                        'users:write' => 'Create users',
                    ],
                ],
            ],
        ]);

        expect($oidc)->toMatchArray([
            'type' => 'openIdConnect',
            'openIdConnectUrl' => 'https://example.com/.well-known/openid-configuration',
        ]);

        expect($tenantKey)->toMatchArray([
            'type' => 'apiKey',
            'name' => 'X-Tenant-Key',
            'in' => 'header',
        ]);

        $typedParameters = is_array($typedMetadataPost['parameters'] ?? null)
            ? $typedMetadataPost['parameters']
            : [];
        $filterParameter = is_array($typedParameters[0] ?? null) ? $typedParameters[0] : [];
        $typedRequestBody = is_array($typedMetadataPost['requestBody'] ?? null)
            ? $typedMetadataPost['requestBody']
            : [];
        $typedRequestContent = is_array($typedRequestBody['content'] ?? null)
            ? $typedRequestBody['content']
            : [];
        $multipart = is_array($typedRequestContent['multipart/form-data'] ?? null)
            ? $typedRequestContent['multipart/form-data']
            : [];
        $typedResponses = is_array($typedMetadataPost['responses'] ?? null)
            ? $typedMetadataPost['responses']
            : [];
        $created = is_array($typedResponses['201'] ?? null) ? $typedResponses['201'] : [];

        expect($filterParameter)->toMatchArray([
            'name' => 'filter',
            'in' => 'query',
            'allowReserved' => true,
            'style' => 'deepObject',
            'explode' => true,
        ]);

        $filterContent = is_array($filterParameter['content'] ?? null) ? $filterParameter['content'] : [];
        $filterJson = is_array($filterContent['application/json'] ?? null) ? $filterContent['application/json'] : [];

        expect($filterJson)->toHaveKey('example', [
            'status' => 'active',
        ]);

        $filterSchema = is_array($filterJson['schema'] ?? null) ? $filterJson['schema'] : [];

        expect($filterSchema)->toMatchArray([
            'type' => 'object',
        ]);

        expect($multipart)->toMatchArray([
            'encoding' => [
                'profile' => [
                    'contentType' => 'application/json',
                    'explode' => false,
                ],
            ],
        ]);

        $createdHeaders = is_array($created['headers'] ?? null) ? $created['headers'] : [];
        $rateLimitHeader = is_array($createdHeaders['X-RateLimit-Remaining'] ?? null)
            ? $createdHeaders['X-RateLimit-Remaining']
            : [];
        $createdContent = is_array($created['content'] ?? null) ? $created['content'] : [];
        $createdJson = is_array($createdContent['application/json'] ?? null)
            ? $createdContent['application/json']
            : [];

        expect($rateLimitHeader)->toMatchArray([
            'description' => 'Remaining request budget.',
            'example' => 99,
            'schema' => [
                'type' => 'integer',
            ],
        ]);

        expect($createdJson)->toMatchArray([
            'examples' => [
                'created' => [
                    '$ref' => '#/components/examples/TypedMetadataUserExample',
                ],
            ],
        ]);
    });

    it('supports typed path items for callbacks and webhooks', function (): void {
        $document = OpenApi::generator()->generate(TypedPathItemsVersion::class)->toArray();
        $webhooks = is_array($document['webhooks'] ?? null) ? $document['webhooks'] : [];
        $userChangedWebhook = is_array($webhooks['user.changed'] ?? null) ? $webhooks['user.changed'] : [];
        $paths = is_array($document['paths'] ?? null) ? $document['paths'] : [];
        $typedPath = is_array($paths['/typed-path-items/{user}'] ?? null) ? $paths['/typed-path-items/{user}'] : [];
        $typedGet = is_array($typedPath['get'] ?? null) ? $typedPath['get'] : [];
        $callbacks = is_array($typedGet['callbacks'] ?? null) ? $typedGet['callbacks'] : [];
        $userChangedCallback = is_array($callbacks['userChanged'] ?? null) ? $callbacks['userChanged'] : [];

        expect($userChangedWebhook)->toMatchArray([
            'summary' => 'Typed webhook',
            'description' => 'Typed webhook path item support.',
        ]);

        $webhookParameters = is_array($userChangedWebhook['parameters'] ?? null)
            ? $userChangedWebhook['parameters']
            : [];
        $webhookServers = is_array($userChangedWebhook['servers'] ?? null) ? $userChangedWebhook['servers'] : [];
        $webhookPost = is_array($userChangedWebhook['post'] ?? null) ? $userChangedWebhook['post'] : [];

        expect($webhookParameters)->toHaveCount(1);
        expect($webhookParameters[0] ?? null)->toBe(['$ref' => '#/components/parameters/WebhookToken']);
        expect($webhookServers)->toHaveCount(1);
        expect($webhookServers[0] ?? null)->toMatchArray(['url' => 'https://hooks.example.com']);
        expect($webhookPost)->toMatchArray([
            'operationId' => 'receiveTypedWebhook',
        ]);

        $callbackPathItem = is_array($userChangedCallback['{$request.query.callbackUrl}'] ?? null)
            ? $userChangedCallback['{$request.query.callbackUrl}']
            : [];

        expect($callbackPathItem)->toMatchArray([
            'summary' => 'User changed callback target',
            'description' => 'Receives user state change events.',
        ]);

        $callbackParameters = is_array($callbackPathItem['parameters'] ?? null)
            ? $callbackPathItem['parameters']
            : [];
        $callbackPost = is_array($callbackPathItem['post'] ?? null) ? $callbackPathItem['post'] : [];

        expect($callbackParameters)->toHaveCount(1);
        expect($callbackParameters[0] ?? null)->toMatchArray([
            'name' => 'delivery',
            'in' => 'query',
        ]);
        expect($callbackPost)->toMatchArray([
            'operationId' => 'deliverTypedPathItemEvent',
        ]);
    });

    it('supports richer typed schema vocabulary helpers', function (): void {
        $document = OpenApi::generator()->generate(TypedSchemaVocabularyVersion::class)->toArray();
        $components = is_array($document['components'] ?? null) ? $document['components'] : [];
        $schemas = is_array($components['schemas'] ?? null) ? $components['schemas'] : [];
        $resource = is_array($schemas['TypedSchemaVocabularyResource'] ?? null)
            ? $schemas['TypedSchemaVocabularyResource']
            : [];
        $properties = is_array($resource['properties'] ?? null) ? $resource['properties'] : [];
        $id = is_array($properties['id'] ?? null) ? $properties['id'] : [];
        $status = is_array($properties['status'] ?? null) ? $properties['status'] : [];
        $nickname = is_array($properties['nickname'] ?? null) ? $properties['nickname'] : [];
        $score = is_array($properties['score'] ?? null) ? $properties['score'] : [];
        $aliases = is_array($properties['aliases'] ?? null) ? $properties['aliases'] : [];
        $metadata = is_array($properties['metadata'] ?? null) ? $properties['metadata'] : [];
        $kind = is_array($properties['kind'] ?? null) ? $properties['kind'] : [];

        expect($resource)->toMatchArray([
            'title' => 'TypedSchemaVocabularyResource',
            'type' => 'object',
        ]);

        expect($id)->toMatchArray([
            'type' => 'string',
            'minLength' => 3,
            'maxLength' => 36,
            'pattern' => '^[a-z0-9_]+$',
            'readOnly' => true,
        ]);

        expect($status)->toMatchArray([
            'default' => 'active',
            'deprecated' => true,
        ]);

        expect($nickname)->toMatchArray([
            'type' => ['string', 'null'],
            'writeOnly' => true,
        ]);

        expect($score)->toMatchArray([
            'type' => 'number',
            'minimum' => 0,
            'exclusiveMaximum' => 100,
            'multipleOf' => 0.5,
        ]);

        expect($aliases)->toMatchArray([
            'type' => 'array',
            'minItems' => 1,
            'maxItems' => 5,
            'uniqueItems' => true,
        ]);

        expect($metadata)->toMatchArray([
            'type' => 'object',
            'additionalProperties' => [
                'type' => 'string',
            ],
        ]);

        expect($kind)->toHaveKey('const', 'resource');
    });

    it('supports typed xml metadata discriminator mappings and object extensions', function (): void {
        $document = OpenApi::generator()->generate(TypedXmlDiscriminatorVersion::class)->toArray();
        $components = is_array($document['components'] ?? null) ? $document['components'] : [];
        $examples = is_array($components['examples'] ?? null) ? $components['examples'] : [];
        $schemas = is_array($components['schemas'] ?? null) ? $components['schemas'] : [];
        $animalExample = is_array($examples['TypedAnimalXml'] ?? null) ? $examples['TypedAnimalXml'] : [];
        $typedAnimal = is_array($schemas['TypedAnimal'] ?? null) ? $schemas['TypedAnimal'] : [];
        $typedCat = is_array($schemas['TypedCat'] ?? null) ? $schemas['TypedCat'] : [];
        $typedCatProperties = is_array($typedCat['properties'] ?? null) ? $typedCat['properties'] : [];
        $typedCatId = is_array($typedCatProperties['id'] ?? null) ? $typedCatProperties['id'] : [];
        $paths = is_array($document['paths'] ?? null) ? $document['paths'] : [];
        $animalsPath = is_array($paths['/typed-xml-animals'] ?? null) ? $paths['/typed-xml-animals'] : [];
        $animalsPost = is_array($animalsPath['post'] ?? null) ? $animalsPath['post'] : [];

        expect($animalExample)->toMatchArray([
            'summary' => 'XML animal',
            'externalValue' => 'https://example.com/examples/animal.xml',
            'x-example' => 'typed-example',
        ]);

        expect($typedAnimal)->toMatchArray([
            'discriminator' => [
                'propertyName' => 'kind',
                'mapping' => [
                    'cat' => '#/components/schemas/TypedCat',
                    'dog' => '#/components/schemas/TypedDog',
                ],
            ],
            'xml' => [
                'name' => 'animal',
                'wrapped' => true,
            ],
        ]);

        expect($typedCat)->toMatchArray([
            'xml' => [
                'name' => 'cat',
                'namespace' => 'https://example.com/animals',
                'prefix' => 'animal',
            ],
        ]);

        expect($typedCatId)->toMatchArray([
            'xml' => [
                'name' => 'id',
                'attribute' => true,
            ],
        ]);

        $requestBody = is_array($animalsPost['requestBody'] ?? null) ? $animalsPost['requestBody'] : [];
        $requestContent = is_array($requestBody['content'] ?? null) ? $requestBody['content'] : [];
        $requestXml = is_array($requestContent['application/xml'] ?? null) ? $requestContent['application/xml'] : [];
        $responses = is_array($animalsPost['responses'] ?? null) ? $animalsPost['responses'] : [];
        $created = is_array($responses['201'] ?? null) ? $responses['201'] : [];
        $links = is_array($created['links'] ?? null) ? $created['links'] : [];
        $getTypedAnimal = is_array($links['GetTypedAnimal'] ?? null) ? $links['GetTypedAnimal'] : [];

        expect($requestBody)->toHaveKey('x-source', 'typed-request-body');
        expect($requestXml)->toHaveKey('x-media', 'xml');
        expect($created)->toHaveKey('x-response', 'typed-response');
        expect($getTypedAnimal)->toMatchArray([
            'operationId' => 'getTypedAnimal',
            'x-link' => 'typed-link',
            'server' => [
                'url' => 'https://api.example.com',
            ],
        ]);
    });

    it('supports long-tail schema keywords and header parameter extensions', function (): void {
        $document = OpenApi::generator()->generate(TypedSchemaTailVersion::class)->toArray();
        $components = is_array($document['components'] ?? null) ? $document['components'] : [];
        $schemas = is_array($components['schemas'] ?? null) ? $components['schemas'] : [];
        $payload = is_array($schemas['TypedSchemaTailPayload'] ?? null) ? $schemas['TypedSchemaTailPayload'] : [];
        $properties = is_array($payload['properties'] ?? null) ? $payload['properties'] : [];
        $tuple = is_array($properties['tuple'] ?? null) ? $properties['tuple'] : [];
        $encoded = is_array($properties['encoded'] ?? null) ? $properties['encoded'] : [];
        $meta = is_array($properties['meta'] ?? null) ? $properties['meta'] : [];
        $requiresBilling = is_array($properties['requiresBilling'] ?? null) ? $properties['requiresBilling'] : [];
        $paths = is_array($document['paths'] ?? null) ? $document['paths'] : [];
        $tailPath = is_array($paths['/typed-schema-tail'] ?? null) ? $paths['/typed-schema-tail'] : [];
        $tailGet = is_array($tailPath['get'] ?? null) ? $tailPath['get'] : [];
        $parameters = is_array($tailGet['parameters'] ?? null) ? $tailGet['parameters'] : [];
        $responses = is_array($tailGet['responses'] ?? null) ? $tailGet['responses'] : [];
        $ok = is_array($responses['200'] ?? null) ? $responses['200'] : [];
        $headers = is_array($ok['headers'] ?? null) ? $ok['headers'] : [];
        $traceHeader = is_array($headers['X-Trace'] ?? null) ? $headers['X-Trace'] : [];

        expect($payload)->toMatchArray([
            'minProperties' => 1,
            'maxProperties' => 8,
            'dependentRequired' => [
                'creditCard' => ['billingAddress'],
            ],
        ]);

        expect($tuple)->toMatchArray([
            'minContains' => 1,
            'maxContains' => 2,
            'unevaluatedItems' => false,
        ]);

        $prefixItems = is_array($tuple['prefixItems'] ?? null) ? $tuple['prefixItems'] : [];
        $prefixItem0 = is_array($prefixItems[0] ?? null) ? $prefixItems[0] : [];
        $prefixItem1 = is_array($prefixItems[1] ?? null) ? $prefixItems[1] : [];

        expect($prefixItem0)->toMatchArray([
            'const' => 'kind',
        ]);

        expect($prefixItem1)->toMatchArray([
            'type' => 'integer',
        ]);

        expect($encoded)->toMatchArray([
            'contentEncoding' => 'base64',
            'contentMediaType' => 'application/json',
        ]);

        expect($meta)->toMatchArray([
            'additionalProperties' => false,
            'unevaluatedProperties' => false,
        ]);

        $propertyNames = is_array($meta['propertyNames'] ?? null) ? $meta['propertyNames'] : [];
        $patternProperties = is_array($meta['patternProperties'] ?? null) ? $meta['patternProperties'] : [];
        $xPatternProperty = is_array($patternProperties['^x-'] ?? null) ? $patternProperties['^x-'] : [];

        expect($propertyNames)->toMatchArray([
            'pattern' => '^[a-z_]+$',
        ]);

        expect($xPatternProperty)->toMatchArray([
            'type' => 'string',
        ]);

        expect($requiresBilling)->toHaveKey('not.type', 'null');

        $dependentSchemas = is_array($payload['dependentSchemas'] ?? null) ? $payload['dependentSchemas'] : [];
        $settingsDependency = is_array($dependentSchemas['settings'] ?? null) ? $dependentSchemas['settings'] : [];
        expect($settingsDependency)->toMatchArray([
            'required' => ['timezone'],
        ]);

        expect($parameters)->toHaveCount(1);
        expect($parameters[0] ?? null)->toMatchArray([
            'x-parameter' => 'tail',
        ]);

        expect($traceHeader)->toMatchArray([
            'x-header' => 'tail',
            'examples' => [
                'trace' => [
                    '$ref' => '#/components/examples/TraceExample',
                ],
            ],
        ]);
    });

    it('fails when operation ids collide within the same document', function (): void {
        expect(fn (): Document => OpenApi::generator()->generate(DuplicateOperationIdVersion::class))
            ->toThrow(DuplicateOperationIdException::class);
    });

    it('fails when a component reference cannot be resolved', function (): void {
        expect(fn (): Document => OpenApi::generator()->generate(BrokenReferenceVersion::class))
            ->toThrow(UnresolvedReferenceException::class);
    });

    it('fails when operations do not declare responses', function (): void {
        $version = new class() implements ApiVersionSpecificationInterface
        {
            public function describe(ApiVersionBuilder $version): ApiVersionBuilder
            {
                $endpoint = new class() implements EndpointSpecificationInterface
                {
                    public function describe(EndpointBuilder $endpoint): EndpointBuilder
                    {
                        return $endpoint
                            ->method('get')
                            ->path('/invalid')
                            ->operationId('invalidEndpointWithoutResponses');
                    }
                };

                return $version
                    ->title('Invalid API')
                    ->version('1.0.0')
                    ->endpoint($endpoint);
            }
        };

        expect(fn (): Document => OpenApi::generator()->generate($version))
            ->toThrow(InvalidOpenApiDocumentException::class, 'must declare at least one response');
    });

    it('fails when path parameters drift from the path template', function (): void {
        $version = new class() implements ApiVersionSpecificationInterface
        {
            public function describe(ApiVersionBuilder $version): ApiVersionBuilder
            {
                $endpoint = new class() implements EndpointSpecificationInterface
                {
                    public function describe(EndpointBuilder $endpoint): EndpointBuilder
                    {
                        return $endpoint
                            ->method('get')
                            ->path('/articles/{article}')
                            ->operationId('invalidArticlePathParameters')
                            ->response('200', OpenApi::response('ok'))
                            ->parameterObject(
                                OpenApi::parameter('other', ParameterLocation::Path)
                                    ->schema(OpenApi::schema()->string()),
                            );
                    }
                };

                return $version
                    ->title('Invalid API')
                    ->version('1.0.0')
                    ->endpoint($endpoint);
            }
        };

        expect(fn (): Document => OpenApi::generator()->generate($version))
            ->toThrow(InvalidOpenApiDocumentException::class, 'missing required path parameter [article]');
    });

    it('fails when required document info metadata is missing', function (): void {
        $version = new class() implements ApiVersionSpecificationInterface
        {
            public function describe(ApiVersionBuilder $version): ApiVersionBuilder
            {
                $endpoint = new class() implements EndpointSpecificationInterface
                {
                    public function describe(EndpointBuilder $endpoint): EndpointBuilder
                    {
                        return $endpoint
                            ->method('get')
                            ->path('/valid')
                            ->operationId('validEndpoint')
                            ->response('200', OpenApi::response('ok'));
                    }
                };

                return $version
                    ->title('Missing version')
                    ->endpoint($endpoint);
            }
        };

        expect(fn (): Document => OpenApi::generator()->generate($version))
            ->toThrow(InvalidOpenApiDocumentException::class, 'info.version');
    });
});
