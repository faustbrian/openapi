<?php declare(strict_types=1);

use Cline\OpenApi\Laravel\Exceptions\RouteBindingException;
use Cline\OpenApi\Laravel\OpenApiGenerator;
use Illuminate\Support\Facades\Artisan;
use Tests\Fixtures\Laravel\Controllers\CreateCustomerController;
use Tests\Fixtures\Laravel\Controllers\ListCustomersController;
use Tests\Fixtures\Laravel\Requests\CreateCustomerRequest;
use Tests\Fixtures\Laravel\Requests\ListCustomersRequest;
use Tests\Fixtures\Laravel\Specifications\BrokenCustomersApiVersion;
use Tests\Fixtures\Laravel\Specifications\CustomersApiVersion;
use Tests\Fixtures\Laravel\Specifications\GeneratedCustomersApiVersion;

function generatedOpenApiPath(string $path = ''): string
{
    $basePath = dirname(__DIR__, 2).'/Generated';

    return $path === '' ? $basePath : $basePath.'/'.$path;
}

it('hydrates endpoint method and path from laravel routes', function (): void {
    $document = resolve(OpenApiGenerator::class)
        ->generate(CustomersApiVersion::class)
        ->toArray();

    $paths = is_array($document['paths'] ?? null) ? $document['paths'] : [];
    $customersPath = is_array($paths['/customers'] ?? null) ? $paths['/customers'] : [];
    $getOperation = is_array($customersPath['get'] ?? null) ? $customersPath['get'] : [];

    expect($getOperation)->toMatchArray([
        'operationId' => 'listCustomers',
        'summary' => 'List customers',
        'x-controller' => ListCustomersController::class,
        'x-route-name' => 'api_customers_list',
        'x-request-handler' => ListCustomersRequest::class,
    ]);
});

it('fails when the declared request handler does not match the controller signature', function (): void {
    expect(fn () => resolve(OpenApiGenerator::class)
        ->generate(BrokenCustomersApiVersion::class))
        ->toThrow(RouteBindingException::class);
});

it('writes generated documents through the artisan command', function (): void {
    $outputPath = sys_get_temp_dir().'/cline-openapi-laravel-test.json';

    if (file_exists($outputPath)) {
        unlink($outputPath);
    }

    Artisan::call('openapi:generate', [
        'version' => 'customers',
        '--output' => $outputPath,
    ]);

    expect(file_exists($outputPath))->toBeTrue();

    $json = file_get_contents($outputPath);

    expect($json)->toContain('"operationId": "listCustomers"');
    expect($json)->toContain('"/customers"');

    unlink($outputPath);
});

it('scaffolds explicit endpoint and schema classes from laravel routes', function (): void {
    $generatedPath = generatedOpenApiPath();

    if (is_dir($generatedPath)) {
        exec('rm -rf '.escapeshellarg($generatedPath));
    }

    Artisan::call('openapi:sync-scaffold');

    $endpointFile = generatedOpenApiPath('OpenApi/Endpoints/ApiCustomersCreateOpenApiEndpointSpecification.php');
    $schemaRegistryFile = generatedOpenApiPath('OpenApi/GeneratedOpenApiSchemaRegistry.php');

    expect(file_exists($endpointFile))->toBeTrue()
        ->and(file_exists($schemaRegistryFile))->toBeTrue();

    $endpointContents = (string) file_get_contents($endpointFile);
    $schemaRegistryContents = (string) file_get_contents($schemaRegistryFile);

    expect($endpointContents)->toContain(CreateCustomerController::class)
        ->and($endpointContents)->toContain(CreateCustomerRequest::class)
        ->and($endpointContents)->toContain("'request_schema' => 'CreateCustomerRequestBody'")
        ->and($schemaRegistryContents)->toContain("'CreateCustomerRequestBody'")
        ->and($schemaRegistryContents)->toContain("'email'")
        ->and($schemaRegistryContents)->toContain("'format' => 'email'");
});

it('can generate a document from scaffolded registries', function (): void {
    $generatedPath = generatedOpenApiPath();

    if (is_dir($generatedPath)) {
        exec('rm -rf '.escapeshellarg($generatedPath));
    }

    Artisan::call('openapi:sync-scaffold');

    $document = resolve(OpenApiGenerator::class)
        ->generate(GeneratedCustomersApiVersion::class)
        ->toArray();

    $paths = is_array($document['paths'] ?? null) ? $document['paths'] : [];
    $customersPath = is_array($paths['/customers'] ?? null) ? $paths['/customers'] : [];
    $customersPost = is_array($customersPath['post'] ?? null) ? $customersPath['post'] : [];
    $requestBody = is_array($customersPost['requestBody'] ?? null) ? $customersPost['requestBody'] : [];
    $content = is_array($requestBody['content'] ?? null) ? $requestBody['content'] : [];
    $json = is_array($content['application/json'] ?? null) ? $content['application/json'] : [];
    $schema = is_array($json['schema'] ?? null) ? $json['schema'] : [];
    $components = is_array($document['components'] ?? null) ? $document['components'] : [];
    $schemas = is_array($components['schemas'] ?? null) ? $components['schemas'] : [];
    $requestSchema = is_array($schemas['CreateCustomerRequestBody'] ?? null) ? $schemas['CreateCustomerRequestBody'] : [];
    $requestSchemaProperties = is_array($requestSchema['properties'] ?? null) ? $requestSchema['properties'] : [];
    $emailProperty = is_array($requestSchemaProperties['email'] ?? null) ? $requestSchemaProperties['email'] : [];

    expect($customersPost['x-controller'] ?? null)->toBe(CreateCustomerController::class)
        ->and($customersPost['operationId'] ?? null)->toBe('api_customers_create')
        ->and($schema['$ref'] ?? null)->toBe('#/components/schemas/CreateCustomerRequestBody')
        ->and($emailProperty['format'] ?? null)->toBe('email');
});
