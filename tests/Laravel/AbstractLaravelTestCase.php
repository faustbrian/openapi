<?php declare(strict_types=1);

namespace Tests\Laravel;

use Cline\OpenApi\Laravel\OpenApiServiceProvider;
use Illuminate\Contracts\Config\Repository;
use Illuminate\Support\Facades\Route;
use Orchestra\Testbench\TestCase as Orchestra;
use Tests\Fixtures\Laravel\Controllers\ListCustomersController;
use Tests\Fixtures\Laravel\Specifications\BrokenCustomersApiVersion;
use Tests\Fixtures\Laravel\Specifications\CustomersApiVersion;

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
    }

    protected function getEnvironmentSetUp($app): void
    {
        $app->make(Repository::class)->set('openapi.versions', [
            'customers' => CustomersApiVersion::class,
            'broken-customers' => BrokenCustomersApiVersion::class,
        ]);
    }
}
