<?php declare(strict_types=1);

namespace Cline\OpenApi\Laravel\Routing;

use Illuminate\Routing\Route;

/**
 * Immutable value object holding the result of a route binding resolution.
 *
 * Produced by {@see RouteBindingResolver::resolve()} when an endpoint specification
 * declares `x-route-name` or `x-controller` vendor extensions. The resolved path,
 * method, controller, and method name are used by {@see OpenApiGenerator} to populate
 * the `paths` section of the generated document.
 *
 * @psalm-immutable
 */
final readonly class ResolvedRoute
{
    /**
     * Create a resolved route value object.
     *
     * @param Route       $route            The underlying Laravel route instance.
     * @param string      $path             URI path with a leading slash (e.g. `'/customers/{id}'`).
     * @param string      $method           Primary HTTP method in upper-case (e.g. `'GET'`).
     * @param string|null $name             Route name, or `null` when the route has no name.
     * @param string      $controller       Fully-qualified controller class name.
     * @param string      $controllerMethod Controller method name; `'__invoke'` for invokable controllers.
     */
    public function __construct(
        public Route $route,
        public string $path,
        public string $method,
        public ?string $name,
        public string $controller,
        public string $controllerMethod,
    ) {}
}
