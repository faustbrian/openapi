<?php declare(strict_types=1);

use Cline\OpenApi\Laravel\Exceptions\RouteBindingException;
use Cline\OpenApi\Laravel\OpenApiGenerator;
use Illuminate\Support\Facades\Artisan;
use Tests\Fixtures\Laravel\Controllers\ListCustomersController;
use Tests\Fixtures\Laravel\Requests\ListCustomersRequest;
use Tests\Fixtures\Laravel\Specifications\BrokenCustomersApiVersion;
use Tests\Fixtures\Laravel\Specifications\CustomersApiVersion;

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
