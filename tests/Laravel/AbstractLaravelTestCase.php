<?php declare(strict_types=1);

namespace Tests\Laravel;

use Cline\OpenApi\Laravel\OpenApiServiceProvider;
use Illuminate\Contracts\Config\Repository;
use Illuminate\Support\Facades\Route;
use Orchestra\Testbench\TestCase as Orchestra;
use Tests\Fixtures\Laravel\Controllers\CreateCustomerController;
use Tests\Fixtures\Laravel\Controllers\ListCustomersController;
use Tests\Fixtures\Laravel\Specifications\BrokenCustomersApiVersion;
use Tests\Fixtures\Laravel\Specifications\CustomersApiVersion;
use Tests\Fixtures\Laravel\Specifications\GeneratedCustomersApiVersion;
use Tests\Generated\OpenApi\GeneratedOpenApiEndpointRegistry;
use Tests\Generated\OpenApi\GeneratedOpenApiSchemaRegistry;

/**
 * @internal
 */
abstract class AbstractLaravelTestCase extends Orchestra
{
    protected function getPackageProviders($app): array
    {
        return [
            OpenApiServiceProvider::class,
        ];
    }

    protected function defineRoutes($router): void
    {
        Route::get('/customers', ListCustomersController::class)
            ->name('api_customers_list');
        Route::post('/customers', CreateCustomerController::class)
            ->name('api_customers_create');
    }

    protected function getEnvironmentSetUp($app): void
    {
        $generatedPath = __DIR__.'/../Generated/OpenApi';

        $app->make(Repository::class)->set('openapi.versions', [
            'customers' => CustomersApiVersion::class,
            'broken-customers' => BrokenCustomersApiVersion::class,
            'generated-customers' => GeneratedCustomersApiVersion::class,
        ]);
        $app->make(Repository::class)->set('openapi.serve.enabled', true);
        $app->make(Repository::class)->set('openapi.serve.path', 'openapi.json');
        $app->make(Repository::class)->set('openapi.serve.route_name', 'openapi.document');
        $app->make(Repository::class)->set('openapi.serve.version', 'customers');
        $app->make(Repository::class)->set('openapi.serve.middleware', []);
        $app->make(Repository::class)->set('openapi.serve.cache.enabled', false);
        $app->make(Repository::class)->set('openapi.serve.cache.store', 'array');
        $app->make(Repository::class)->set('openapi.serve.cache.ttl', 300);
        $app->make(Repository::class)->set('openapi.serve.cache.key');
        $app->make(Repository::class)->set('openapi.scaffold.output_path', $generatedPath);
        $app->make(Repository::class)->set('openapi.scaffold.base_namespace', 'Tests\\Generated\\OpenApi');
        $app->make(Repository::class)->set('openapi.scaffold.endpoint_namespace', 'Tests\\Generated\\OpenApi\\Endpoints');
        $app->make(Repository::class)->set('openapi.scaffold.endpoint_registry_class', GeneratedOpenApiEndpointRegistry::class);
        $app->make(Repository::class)->set('openapi.scaffold.schema_registry_class', GeneratedOpenApiSchemaRegistry::class);
        $app->make(Repository::class)->set('openapi.scaffold.route_name_prefix', 'api_');
    }
}
