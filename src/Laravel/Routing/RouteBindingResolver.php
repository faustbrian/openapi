<?php declare(strict_types=1);

namespace Cline\OpenApi\Laravel\Routing;

use Cline\OpenApi\Laravel\Exceptions\RouteBindingException;
use Illuminate\Routing\Route;
use Illuminate\Routing\Router;
use ReflectionMethod;
use ReflectionNamedType;

use function array_filter;
use function array_values;
use function explode;
use function is_string;
use function mb_ltrim;
use function str_contains;

/**
 * Validates OpenAPI endpoint vendor extensions against the application's live route table.
 *
 * Resolves `x-route-name`, `x-controller`, and `x-controller-method` declarations on an operation array to a {@see
 * ResolvedRoute} value object. Resolution priority: 1. If `x-route-name` is present, look up the named route and
 * optionally verify the
 *    controller and method match the declared values.
 * 2. Otherwise if `x-controller` is present, scan all routes for a matching
 *    controller/method combination.
 * 3. If neither is present, return `null` and skip validation.
 *
 * After resolution, {@see validateRequestHandler()} further verifies that the declared `x-request-handler` matches the
 * first non-builtin parameter type on the controller method, ensuring that the FormRequest declared in the spec is
 * actually used by the route handler.
 *
 * @psalm-immutable
 */
final readonly class RouteBindingResolver
{
    /**
     * Create the resolver with the application router.
     *
     * @param Router $router The application router used to look up routes by name or action.
     */
    public function __construct(
        private Router $router,
    ) {}

    /**
     * Resolve and validate the operation's route binding vendor extensions.
     *
     * Returns `null` when the operation declares no `x-route-name` or `x-controller`, allowing endpoints without route
     * binding to pass through unchanged.
     *
     * @param  array<string, mixed>  $operation Serialized operation array from an endpoint builder.
     * @throws RouteBindingException If the declared route or controller cannot be found or mismatches.
     * @return null|ResolvedRoute    Resolved route info, or `null` if no binding is declared.
     */
    public function resolve(array $operation): ?ResolvedRoute
    {
        $routeName = $operation['x-route-name'] ?? null;
        $controller = $operation['x-controller'] ?? null;
        $controllerMethod = is_string($operation['x-controller-method'] ?? null)
            ? $operation['x-controller-method']
            : '__invoke';

        if (is_string($routeName)) {
            $route = $this->router->getRoutes()->getByName($routeName);

            if ($route === null) {
                throw RouteBindingException::forMissingRoute($routeName);
            }

            return $this->validateResolvedRoute(
                route: $route,
                routeName: $routeName,
                expectedController: is_string($controller) ? $controller : null,
                expectedControllerMethod: $controllerMethod,
            );
        }

        if (is_string($controller)) {
            /** @var array<int, Route> $routes */
            $routes = $this->router->getRoutes()->getRoutes();

            foreach ($routes as $route) {
                $resolved = $this->controllerActionFromRoute($route);

                if ($resolved === null) {
                    continue;
                }

                if ($resolved['controller'] !== $controller) {
                    continue;
                }

                if ($resolved['method'] !== $controllerMethod) {
                    continue;
                }

                return new ResolvedRoute(
                    route: $route,
                    path: '/'.mb_ltrim($route->uri(), '/'),
                    method: $this->primaryMethod($route->methods()),
                    name: $route->getName(),
                    controller: $resolved['controller'],
                    controllerMethod: $resolved['method'],
                );
            }

            throw RouteBindingException::forMissingController($controller, $controllerMethod);
        }

        return null;
    }

    /**
     * Validate that the declared `x-request-handler` matches the controller method's parameter type.
     *
     * Reflects on the controller method and checks whether any non-builtin parameter type matches the declared handler
     * class. A `null` handler skips validation entirely.
     *
     * @param  ResolvedRoute         $route          The resolved route to inspect.
     * @param  null|string           $requestHandler The `x-request-handler` value, or `null` to skip.
     * @throws RouteBindingException If the handler class does not match the method's parameter type.
     */
    public function validateRequestHandler(ResolvedRoute $route, ?string $requestHandler): void
    {
        if ($requestHandler === null) {
            return;
        }

        $reflection = new ReflectionMethod($route->controller, $route->controllerMethod);
        $parameters = $reflection->getParameters();

        foreach ($parameters as $parameter) {
            $type = $parameter->getType();

            if (!$type instanceof ReflectionNamedType) {
                continue;
            }

            if ($type->isBuiltin()) {
                continue;
            }

            if ($type->getName() === $requestHandler) {
                return;
            }
        }

        $actual = $this->firstObjectParameterType($reflection) ?? 'none';

        throw RouteBindingException::forRequestHandlerMismatch(
            controller: $route->controller,
            method: $route->controllerMethod,
            expectedRequest: $requestHandler,
            actualRequest: $actual,
        );
    }

    /**
     * Validate that the named route's controller and method match the declared values.
     *
     * @param  Route                 $route                    The Laravel route resolved from the route name.
     * @param  string                $routeName                The `x-route-name` value used for error messages.
     * @param  null|string           $expectedController       The `x-controller` value, or `null` to skip controller check.
     * @param  string                $expectedControllerMethod The `x-controller-method` value.
     * @throws RouteBindingException If the controller or method does not match.
     */
    private function validateResolvedRoute(
        Route $route,
        string $routeName,
        ?string $expectedController,
        string $expectedControllerMethod,
    ): ResolvedRoute {
        $resolved = $this->controllerActionFromRoute($route);

        if ($expectedController !== null && $resolved !== null && $resolved['controller'] !== $expectedController) {
            throw RouteBindingException::forControllerMismatch(
                routeName: $routeName,
                expectedController: $expectedController,
                actualController: $resolved['controller'],
            );
        }

        if ($resolved !== null && $resolved['method'] !== $expectedControllerMethod) {
            throw RouteBindingException::forMethodMismatch(
                routeName: $routeName,
                expectedMethod: $expectedControllerMethod,
                actualMethod: $resolved['method'],
            );
        }

        return new ResolvedRoute(
            route: $route,
            path: '/'.mb_ltrim($route->uri(), '/'),
            method: $this->primaryMethod($route->methods()),
            name: $route->getName(),
            controller: $resolved['controller'] ?? ($expectedController ?? 'Closure'),
            controllerMethod: $resolved['method'] ?? $expectedControllerMethod,
        );
    }

    /**
     * Extract the controller class and method from a route's action.
     *
     * Returns `null` for closure routes. Invokable controllers without `@` in the action name are returned with
     * `__invoke` as the method.
     *
     * @return null|array{controller: string, method: string}
     */
    private function controllerActionFromRoute(Route $route): ?array
    {
        $actionName = $route->getActionName();

        if ($actionName === 'Closure') {
            return null;
        }

        if (!str_contains($actionName, '@')) {
            return [
                'controller' => $actionName,
                'method' => '__invoke',
            ];
        }

        [$controller, $method] = explode('@', $actionName, 2);

        return [
            'controller' => $controller,
            'method' => $method,
        ];
    }

    /**
     * Select the primary HTTP method from a route's method list.
     *
     * Filters out `HEAD` and `OPTIONS` and returns the first remaining method. Falls back to the first method in the
     * original list, then `'GET'` if the list is empty.
     *
     * @param  array<int|string, mixed> $methods Route method list from `$route->methods()`.
     * @return string                   Upper-case HTTP method (e.g. `'GET'`, `'POST'`).
     */
    private function primaryMethod(array $methods): string
    {
        /** @var list<string> $normalizedMethods */
        $normalizedMethods = array_values(array_filter(
            $methods,
            is_string(...),
        ));

        $filtered = array_values(array_filter(
            $normalizedMethods,
            static fn (string $method): bool => $method !== 'HEAD' && $method !== 'OPTIONS',
        ));

        return $filtered[0] ?? $normalizedMethods[0] ?? 'GET';
    }

    /**
     * Return the class name of the first non-builtin parameter in a reflected method.
     *
     * Used to report the actual request handler type when a mismatch is detected.
     *
     * @param  ReflectionMethod $reflection The reflected controller method.
     * @return null|string      The first non-builtin type name, or `null` if none is found.
     */
    private function firstObjectParameterType(ReflectionMethod $reflection): ?string
    {
        foreach ($reflection->getParameters() as $parameter) {
            $type = $parameter->getType();

            if (!$type instanceof ReflectionNamedType) {
                continue;
            }

            if ($type->isBuiltin()) {
                continue;
            }

            return $type->getName();
        }

        return null;
    }
}
