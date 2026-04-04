<?php declare(strict_types=1);

namespace Cline\OpenApi\Laravel;

use Cline\OpenApi\Laravel\Console\GenerateOpenApiCommand;
use Cline\OpenApi\Laravel\Console\SyncScaffoldCommand;
use Cline\OpenApi\Laravel\Http\Controllers\ShowOpenApiDocumentController;
use Cline\OpenApi\Laravel\Routing\RouteBindingResolver;
use Cline\OpenApi\Laravel\Scaffolding\FormRequestSchemaExtractor;
use Cline\OpenApi\Laravel\Scaffolding\RouteEndpointScaffolder;
use Illuminate\Contracts\Config\Repository;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Routing\Route as LaravelRoute;
use Illuminate\Routing\Router;
use Illuminate\Support\ServiceProvider;
use Override;

use function config;
use function config_path;
use function is_array;
use function is_string;
use function mb_ltrim;

/**
 * Laravel service provider for the OpenAPI package.
 *
 * Registers the following singletons in the application container: - {@see RouteBindingResolver}: validates endpoint
 * declarations against the route table. - {@see OpenApiGenerator}: the Laravel-aware document generator. - {@see
 * FormRequestSchemaExtractor}: extracts OpenAPI schemas from FormRequest validation rules. - {@see
 * RouteEndpointScaffolder}: generates PHP scaffold classes from named routes.
 *
 * Publishes `config/openapi.php` under the `openapi-config` tag. Artisan commands are registered only when running in
 * the console to avoid unnecessary overhead in web requests.
 */
final class OpenApiServiceProvider extends ServiceProvider
{
    /**
     * Register all package bindings in the service container.
     */
    #[Override()]
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../../config/openapi.php', 'openapi');

        $this->app->singleton(static function (Application $app): RouteBindingResolver {
            /** @var Router $router */
            $router = $app->make(Router::class);

            return new RouteBindingResolver($router);
        });

        $this->app->singleton(static function (Application $app): OpenApiGenerator {
            /** @var RouteBindingResolver $resolver */
            $resolver = $app->make(RouteBindingResolver::class);

            return new OpenApiGenerator($resolver);
        });

        $this->app->singleton(FormRequestSchemaExtractor::class);
        $this->app->singleton(static function (Application $app): RouteEndpointScaffolder {
            /** @var Router $router */
            $router = $app->make(Router::class);

            /** @var Repository $config */
            $config = $app->make(Repository::class);

            /** @var FormRequestSchemaExtractor $extractor */
            $extractor = $app->make(FormRequestSchemaExtractor::class);

            return new RouteEndpointScaffolder($router, $config, $extractor);
        });
    }

    /**
     * Publish config and register Artisan commands.
     *
     * Commands are registered only when running in the console.
     */
    public function boot(): void
    {
        $this->publishes([
            __DIR__.'/../../config/openapi.php' => config_path('openapi.php'),
        ], 'openapi-config');

        $this->registerDocumentRoute();

        if (!$this->app->runningInConsole()) {
            return;
        }

        $this->commands([
            GenerateOpenApiCommand::class,
            SyncScaffoldCommand::class,
        ]);
    }

    private function registerDocumentRoute(): void
    {
        if (config('openapi.serve.enabled', false) !== true) {
            return;
        }

        /** @var Router $router */
        $router = $this->app->make(Router::class);
        $path = config('openapi.serve.path', 'openapi.json');
        $routeName = config('openapi.serve.route_name', 'openapi.document');
        $middleware = config('openapi.serve.middleware', ['web']);

        $normalizedPath = is_string($path) && $path !== ''
            ? '/'.mb_ltrim($path, '/')
            : '/openapi.json';

        /** @var LaravelRoute $route */
        $route = $router->middleware(is_array($middleware) ? $middleware : [])
            ->get($normalizedPath, ShowOpenApiDocumentController::class);

        if (!is_string($routeName) || $routeName === '') {
            return;
        }

        $route->name($routeName);
    }
}
