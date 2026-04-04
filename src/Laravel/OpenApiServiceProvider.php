<?php declare(strict_types=1);

namespace Cline\OpenApi\Laravel;

use Cline\OpenApi\Laravel\Console\GenerateOpenApiCommand;
use Cline\OpenApi\Laravel\Console\SyncScaffoldCommand;
use Cline\OpenApi\Laravel\Routing\RouteBindingResolver;
use Cline\OpenApi\Laravel\Scaffolding\FormRequestSchemaExtractor;
use Cline\OpenApi\Laravel\Scaffolding\RouteEndpointScaffolder;
use Illuminate\Contracts\Config\Repository;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Routing\Router;
use Illuminate\Support\ServiceProvider;
use Override;

use function config_path;

final class OpenApiServiceProvider extends ServiceProvider
{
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

    public function boot(): void
    {
        $this->publishes([
            __DIR__.'/../../config/openapi.php' => config_path('openapi.php'),
        ], 'openapi-config');

        if (!$this->app->runningInConsole()) {
            return;
        }

        $this->commands([
            GenerateOpenApiCommand::class,
            SyncScaffoldCommand::class,
        ]);
    }
}
