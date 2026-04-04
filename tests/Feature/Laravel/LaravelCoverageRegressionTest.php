<?php declare(strict_types=1);

use Cline\OpenApi\Builders\ApiVersionBuilder;
use Cline\OpenApi\Builders\EndpointBuilder;
use Cline\OpenApi\Contracts\ApiVersionSpecificationInterface;
use Cline\OpenApi\Contracts\EndpointSpecificationInterface;
use Cline\OpenApi\Enums\SecuritySchemeType;
use Cline\OpenApi\Exceptions\DuplicateOperationIdException;
use Cline\OpenApi\Exceptions\UnresolvedReferenceException;
use Cline\OpenApi\Laravel\Console\GenerateOpenApiCommand;
use Cline\OpenApi\Laravel\Exceptions\RouteBindingException;
use Cline\OpenApi\Laravel\Http\Controllers\ShowOpenApiDocumentController;
use Cline\OpenApi\Laravel\OpenApiGenerator;
use Cline\OpenApi\Laravel\Routing\ResolvedRoute;
use Cline\OpenApi\Laravel\Routing\RouteBindingResolver;
use Cline\OpenApi\Laravel\Scaffolding\FormRequestSchemaExtractor;
use Cline\OpenApi\Laravel\Scaffolding\GeneratedEndpointDescriber;
use Cline\OpenApi\Laravel\Scaffolding\RouteEndpointScaffolder;
use Cline\OpenApi\OpenApi;
use Illuminate\Contracts\Http\Kernel;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Route;
use Illuminate\Testing\TestResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Tests\Fixtures\Laravel\Controllers\CreateCustomerController;
use Tests\Fixtures\Laravel\Controllers\ListCustomersController;
use Tests\Fixtures\Laravel\Controllers\MethodCustomersController;
use Tests\Fixtures\Laravel\Controllers\PingController;
use Tests\Fixtures\Laravel\Requests\ComplexCustomersRequest;
use Tests\Fixtures\Laravel\Requests\ListCustomersRequest;
use Tests\Fixtures\Laravel\Requests\WrongCustomersRequest;
use Tests\Fixtures\Laravel\Specifications\CachedDocumentApiVersion;
use Tests\Fixtures\Laravel\Specifications\CustomersApiVersion;
use Tests\Fixtures\Laravel\Specifications\GeneratedCustomersApiVersion;
use Tests\Generated\OpenApi\GeneratedOpenApiEndpointRegistry;
use Tests\Generated\OpenApi\GeneratedOpenApiSchemaRegistry;

/**
 * @return TestResponse<Response>
 */
function requestOpenApiDocument(string $uri = '/openapi.json'): TestResponse
{
    $request = Request::create($uri, Symfony\Component\HttpFoundation\Request::METHOD_GET);
    $response = resolve(Kernel::class)->handle($request);

    return TestResponse::fromBaseResponse($response);
}

it('covers route binding resolver success and failure branches', function (): void {
    Route::get('/customers/method', [MethodCustomersController::class, 'index'])
        ->name('api_customers_method');
    Route::get('/ping', PingController::class)
        ->name('api_ping');

    $resolver = resolve(RouteBindingResolver::class);

    expect($resolver->resolve([]))->toBeNull();

    expect(fn () => $resolver->resolve([
        'x-route-name' => 'missing_route',
    ]))->toThrow(RouteBindingException::class, 'Route [missing_route] was not found');

    expect(fn () => $resolver->resolve([
        'x-controller' => 'App\\Http\\Controllers\\MissingController',
    ]))->toThrow(RouteBindingException::class, 'Controller [App\\Http\\Controllers\\MissingController@__invoke] was not found');

    $resolvedByController = $resolver->resolve([
        'x-controller' => MethodCustomersController::class,
        'x-controller-method' => 'index',
    ]);

    expect($resolvedByController)->toBeInstanceOf(ResolvedRoute::class);

    if (!$resolvedByController instanceof ResolvedRoute) {
        return;
    }

    expect($resolvedByController->path)->toBe('/customers/method')
        ->and($resolvedByController->method)->toBe('GET')
        ->and($resolvedByController->name)->toBe('api_customers_method')
        ->and($resolvedByController->controller)->toBe(MethodCustomersController::class)
        ->and($resolvedByController->controllerMethod)->toBe('index');

    expect(fn () => $resolver->resolve([
        'x-route-name' => 'api_customers_list',
        'x-controller' => CreateCustomerController::class,
    ]))->toThrow(RouteBindingException::class, 'resolves to controller');

    expect(fn () => $resolver->resolve([
        'x-route-name' => 'api_customers_list',
        'x-controller' => ListCustomersController::class,
        'x-controller-method' => 'index',
    ]))->toThrow(RouteBindingException::class, 'resolves to controller method');

    $listRoute = $resolver->resolve([
        'x-route-name' => 'api_customers_list',
    ]);

    expect($listRoute)->toBeInstanceOf(ResolvedRoute::class);

    if (!$listRoute instanceof ResolvedRoute) {
        return;
    }

    $resolver->validateRequestHandler($listRoute, ListCustomersRequest::class);
    $resolver->validateRequestHandler($listRoute, null);

    expect(fn () => $resolver->validateRequestHandler(
        $listRoute,
        WrongCustomersRequest::class,
    ))->toThrow(RouteBindingException::class, 'expects request');

    $pingRoute = $resolver->resolve([
        'x-controller' => PingController::class,
    ]);

    expect($pingRoute)->toBeInstanceOf(ResolvedRoute::class);

    if (!$pingRoute instanceof ResolvedRoute) {
        return;
    }

    expect(fn () => $resolver->validateRequestHandler(
        $pingRoute,
        ListCustomersRequest::class,
    ))->toThrow(RouteBindingException::class, 'expects request [none]');
});

it('extracts complex query and request schemas from form requests', function (): void {
    $extractor = new FormRequestSchemaExtractor();

    $parameters = $extractor->queryParameters(ComplexCustomersRequest::class);
    $parametersByName = [];

    foreach ($parameters as $parameter) {
        $name = $parameter['name'] ?? null;

        if (!is_string($name)) {
            continue;
        }

        $parametersByName[$name] = $parameter;
    }

    $parameterNames = array_keys($parametersByName);

    expect($parameterNames)->toContain(
        'customer_id',
        'status',
        'filter[token_id]',
        'filters[*][name]',
        'filters[*][score]',
    );

    expect($parameterNames)->not->toContain('user_id');

    expect($parametersByName['customer_id'] ?? null)->toMatchArray([
        'required' => true,
        'schema' => ['type' => 'string', 'format' => 'uuid'],
    ]);

    expect($parametersByName['status'] ?? null)->toMatchArray([
        'required' => false,
        'schema' => [
            'type' => 'string',
            'nullable' => true,
            'enum' => ['active', 'inactive'],
        ],
    ]);

    $extracted = $extractor->extract(ComplexCustomersRequest::class);
    $definition = $extracted['definition'];
    $properties = is_array($definition['properties'] ?? null) ? $definition['properties'] : [];
    $filters = is_array($properties['filters'] ?? null) ? $properties['filters'] : [];
    $filterItems = is_array($filters['items'] ?? null) ? $filters['items'] : [];
    $filterItemProperties = is_array($filterItems['properties'] ?? null) ? $filterItems['properties'] : [];
    $customerId = is_array($properties['customer_id'] ?? null) ? $properties['customer_id'] : [];
    $status = is_array($properties['status'] ?? null) ? $properties['status'] : [];
    $filter = is_array($properties['filter'] ?? null) ? $properties['filter'] : [];
    $filterProperties = is_array($filter['properties'] ?? null) ? $filter['properties'] : [];
    $filterTokenId = is_array($filterProperties['token_id'] ?? null) ? $filterProperties['token_id'] : [];
    $filterItemName = is_array($filterItemProperties['name'] ?? null) ? $filterItemProperties['name'] : [];
    $filterItemScore = is_array($filterItemProperties['score'] ?? null) ? $filterItemProperties['score'] : [];
    $email = is_array($properties['email'] ?? null) ? $properties['email'] : [];
    $website = is_array($properties['website'] ?? null) ? $properties['website'] : [];
    $publishedAt = is_array($properties['published_at'] ?? null) ? $properties['published_at'] : [];

    expect($extracted['name'])->toBe('ComplexCustomersRequestBody')
        ->and($definition['type'])->toBe('object')
        ->and($definition['required'])->toContain('customer_id', 'filter')
        ->and($properties)->not->toHaveKey('user_id')
        ->and($customerId)->toMatchArray([
            'type' => 'string',
            'format' => 'uuid',
        ])
        ->and($status)->toMatchArray([
            'type' => 'string',
            'nullable' => true,
            'enum' => ['active', 'inactive'],
        ])
        ->and($filterTokenId)->toMatchArray([
            'type' => 'integer',
        ])
        ->and($filters['type'])->toBe('array')
        ->and($filterItems['type'])->toBe('object')
        ->and($filterItemName)->toMatchArray([
            'type' => 'string',
            'maxLength' => 20,
        ])
        ->and($filterItemScore)->toMatchArray([
            'type' => 'number',
            'minimum' => 1,
            'maximum' => 10,
        ])
        ->and($email['format'] ?? null)->toBe('email')
        ->and($website['format'] ?? null)->toBe('uri')
        ->and($publishedAt['format'] ?? null)->toBe('date');
});

it('describes generated endpoints with defaults parameters and fragments', function (): void {
    $definition = [
        'route_name' => 'api_generated_index',
        'controller' => ListCustomersController::class,
        'controller_method' => 'index',
        'request_handler' => ListCustomersRequest::class,
        'description' => 'Generated endpoint description.',
        'tags' => ['Customers', 123],
        'path_parameters' => [
            ['name' => 'customer', 'required' => true, 'schema' => ['type' => 'string']],
            'invalid',
        ],
        'query_parameters' => [
            ['name' => 'page[size]', 'required' => false, 'schema' => ['type' => 'integer']],
        ],
        'request_schema' => 'ComplexCustomersRequestBody',
        'request_body_required' => false,
        'request_content_type' => 'application/vnd.api+json',
        'success_status' => '202',
        'success_description' => 'Accepted.',
        'operation_fragment' => [
            'deprecated' => true,
            'x-extra-fragment' => 'present',
        ],
    ];

    $operation = GeneratedEndpointDescriber::describe(
        new EndpointBuilder(),
        $definition,
    )->toArray();
    $parameters = is_array($operation['parameters'] ?? null) ? $operation['parameters'] : [];
    $requestBody = is_array($operation['requestBody'] ?? null) ? $operation['requestBody'] : [];
    $content = is_array($requestBody['content'] ?? null) ? $requestBody['content'] : [];
    $jsonApi = is_array($content['application/vnd.api+json'] ?? null)
        ? $content['application/vnd.api+json']
        : [];
    $jsonApiSchema = is_array($jsonApi['schema'] ?? null) ? $jsonApi['schema'] : [];
    $responses = is_array($operation['responses'] ?? null) ? $operation['responses'] : [];
    $pathParameter = is_array($parameters[0] ?? null) ? $parameters[0] : [];
    $queryParameter = is_array($parameters[1] ?? null) ? $parameters[1] : [];
    $acceptedResponse = is_array($responses['202'] ?? null) ? $responses['202'] : [];

    expect($operation)->toMatchArray([
        'x-route-name' => 'api_generated_index',
        'x-controller' => ListCustomersController::class,
        'x-controller-method' => 'index',
        'x-request-handler' => ListCustomersRequest::class,
        'operationId' => 'api_generated_index',
        'summary' => 'api_generated_index',
        'description' => 'Generated endpoint description.',
        'tags' => ['Customers'],
        'deprecated' => true,
        'x-extra-fragment' => 'present',
    ]);

    expect($parameters)->toHaveCount(2)
        ->and($pathParameter['in'] ?? null)->toBe('path')
        ->and($queryParameter['in'] ?? null)->toBe('query')
        ->and($requestBody['required'] ?? null)->toBeFalse()
        ->and($jsonApiSchema['$ref'] ?? null)->toBe('#/components/schemas/ComplexCustomersRequestBody')
        ->and($acceptedResponse['description'] ?? null)->toBe('Accepted.');
});

it('covers generator and command branches for duplicate refs and sync flows', function (): void {
    $generator = resolve(OpenApiGenerator::class);

    $securedVersion = new class() implements ApiVersionSpecificationInterface
    {
        public function describe(ApiVersionBuilder $version): ApiVersionBuilder
        {
            $endpoint = new class() implements EndpointSpecificationInterface
            {
                public function describe(EndpointBuilder $endpoint): EndpointBuilder
                {
                    return $endpoint
                        ->method('GET')
                        ->path('/manual-security')
                        ->operationId('manualSecurity')
                        ->summary('Manual security')
                        ->response('200', OpenApi::response('ok'));
                }
            };

            return $version
                ->title('Secured')
                ->version('2026-04')
                ->securityScheme(
                    'bearer',
                    OpenApi::securityScheme(SecuritySchemeType::Http)
                        ->scheme('bearer')
                        ->bearerFormat('JWT'),
                )
                ->securityRequirement('bearer')
                ->endpoint($endpoint);
        }
    };

    $securedDocument = $generator->generate($securedVersion)->toArray();
    $securedPaths = is_array($securedDocument['paths'] ?? null) ? $securedDocument['paths'] : [];
    $manualSecurityPath = is_array($securedPaths['/manual-security'] ?? null) ? $securedPaths['/manual-security'] : [];
    $manualSecurityOperation = is_array($manualSecurityPath['get'] ?? null) ? $manualSecurityPath['get'] : [];

    expect($securedDocument['security'] ?? null)->toBe([['bearer' => []]])
        ->and($manualSecurityOperation['security'] ?? null)->toBe([['bearer' => []]]);

    $duplicateVersion = new class() implements ApiVersionSpecificationInterface
    {
        public function describe(ApiVersionBuilder $version): ApiVersionBuilder
        {
            $first = new class() implements EndpointSpecificationInterface
            {
                public function describe(EndpointBuilder $endpoint): EndpointBuilder
                {
                    return $endpoint
                        ->method('GET')
                        ->path('/duplicates/one')
                        ->operationId('duplicateOperation')
                        ->summary('Duplicate one')
                        ->response('200', OpenApi::response('ok'));
                }
            };

            $second = new class() implements EndpointSpecificationInterface
            {
                public function describe(EndpointBuilder $endpoint): EndpointBuilder
                {
                    return $endpoint
                        ->method('GET')
                        ->path('/duplicates/two')
                        ->operationId('duplicateOperation')
                        ->summary('Duplicate two')
                        ->response('200', OpenApi::response('ok'));
                }
            };

            return $version
                ->title('Duplicate')
                ->version('2026-04')
                ->endpoint($first)
                ->endpoint($second);
        }
    };

    expect(fn () => $generator->generate($duplicateVersion))
        ->toThrow(DuplicateOperationIdException::class);

    $unresolvedReferenceVersion = new class() implements ApiVersionSpecificationInterface
    {
        public function describe(ApiVersionBuilder $version): ApiVersionBuilder
        {
            $endpoint = new class() implements EndpointSpecificationInterface
            {
                public function describe(EndpointBuilder $endpoint): EndpointBuilder
                {
                    return $endpoint
                        ->method('GET')
                        ->path('/missing-ref')
                        ->operationId('missingRef')
                        ->summary('Missing ref')
                        ->response(
                            '200',
                            OpenApi::response('ok')->jsonContent(OpenApi::ref('MissingSchema')),
                        );
                }
            };

            return $version
                ->title('Missing ref')
                ->version('2026-04')
                ->endpoint($endpoint);
        }
    };

    expect(fn () => $generator->generate($unresolvedReferenceVersion))
        ->toThrow(UnresolvedReferenceException::class);

    config()->set('openapi.versions', []);
    expect(Artisan::call('openapi:generate'))->toBe(GenerateOpenApiCommand::FAILURE)
        ->and(Artisan::output())->toContain('No OpenAPI versions are configured.');

    config()->set('openapi.versions', [
        'customers' => CustomersApiVersion::class,
    ]);

    expect(Artisan::call('openapi:generate', [
        'version' => 'missing-version',
    ]))->toBe(GenerateOpenApiCommand::FAILURE)
        ->and(Artisan::output())->toContain('OpenAPI version [missing-version] is not configured.');

    $outputPath = sys_get_temp_dir().'/cline-openapi-all';
    $scaffoldPath = sys_get_temp_dir().'/cline-openapi-scaffold';

    if (is_dir($outputPath)) {
        exec('rm -rf '.escapeshellarg($outputPath));
    }

    if (is_dir($scaffoldPath)) {
        exec('rm -rf '.escapeshellarg($scaffoldPath));
    }

    config()->set('openapi.output_path', $outputPath);
    config()->set('openapi.versions', [
        'customers' => CustomersApiVersion::class,
        'generated-customers' => GeneratedCustomersApiVersion::class,
    ]);
    config()->set('openapi.scaffold.sync_before_generate', true);
    config()->set('openapi.scaffold.output_path', $scaffoldPath.'/OpenApi');
    config()->set('openapi.scaffold.base_namespace', 'Tests\\Generated\\OpenApi');
    config()->set('openapi.scaffold.endpoint_namespace', 'Tests\\Generated\\OpenApi\\Endpoints');
    config()->set('openapi.scaffold.endpoint_registry_class', GeneratedOpenApiEndpointRegistry::class);
    config()->set('openapi.scaffold.schema_registry_class', GeneratedOpenApiSchemaRegistry::class);

    expect(Artisan::call('openapi:generate'))->toBe(GenerateOpenApiCommand::SUCCESS)
        ->and(file_exists($outputPath.'/customers.openapi.json'))->toBeTrue()
        ->and(file_exists($outputPath.'/generated-customers.openapi.json'))->toBeTrue()
        ->and(file_exists($scaffoldPath.'/OpenApi/GeneratedOpenApiEndpointRegistry.php'))->toBeTrue();

    expect(resolve(RouteEndpointScaffolder::class)->generate())->toMatchArray([
        'endpoint_count' => 2,
    ]);
});

it('serves the configured openapi document over the public route', function (): void {
    config()->set('openapi.serve.version', 'customers');

    $response = requestOpenApiDocument();

    $document = $response->json();
    $document = is_array($document) ? $document : [];

    $paths = is_array($document['paths'] ?? null) ? $document['paths'] : [];
    $customersPath = is_array($paths['/customers'] ?? null) ? $paths['/customers'] : [];
    $getOperation = is_array($customersPath['get'] ?? null) ? $customersPath['get'] : [];

    $response->assertOk();

    expect($getOperation['operationId'] ?? null)->toBe('listCustomers')
        ->and($response->headers->get('Cache-Control'))->toBe('no-store, private');
});

it('serves the only configured version when no explicit served version is set', function (): void {
    CachedDocumentApiVersion::reset();

    config()->set('openapi.versions', [
        'cached' => CachedDocumentApiVersion::class,
    ]);
    config()->set('openapi.serve.version');
    config()->set('openapi.serve.cache.enabled', false);

    $response = requestOpenApiDocument();

    $document = $response->json();
    $document = is_array($document) ? $document : [];

    $paths = is_array($document['paths'] ?? null) ? $document['paths'] : [];

    $response->assertOk();

    expect(array_key_exists('/cached-document', $paths))->toBeTrue()
        ->and(CachedDocumentApiVersion::describeCount())->toBe(1);
});

it('caches the served openapi document when route caching is enabled', function (): void {
    CachedDocumentApiVersion::reset();

    config()->set('openapi.versions', [
        'cached' => CachedDocumentApiVersion::class,
    ]);
    config()->set('openapi.serve.version', 'cached');
    config()->set('openapi.serve.cache.enabled', true);
    config()->set('openapi.serve.cache.ttl', 600);
    config()->set('openapi.serve.cache.key', 'tests.open_api.cached');

    requestOpenApiDocument()->assertOk();
    $second = requestOpenApiDocument();

    $second->assertOk();

    expect(CachedDocumentApiVersion::describeCount())->toBe(1)
        ->and($second->headers->get('Cache-Control'))->toContain('public')
        ->and($second->headers->get('Cache-Control'))->toContain('max-age=600');
});

it('returns not found when the configured served version does not exist', function (): void {
    config()->set('openapi.serve.version', 'missing-version');

    $controller = resolve(ShowOpenApiDocumentController::class);

    expect(fn () => $controller())
        ->toThrow(NotFoundHttpException::class);
});
