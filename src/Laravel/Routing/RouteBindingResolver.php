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
 * @psalm-immutable
 */
final readonly class RouteBindingResolver
{
    public function __construct(
        private Router $router,
    ) {}

    /**
     * @param array<string, mixed> $operation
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
     * @param array<int|string, mixed> $methods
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
