<?php declare(strict_types=1);

namespace Cline\OpenApi\Laravel\Exceptions;

use RuntimeException;

use function sprintf;

/**
 * Thrown when an OpenAPI specification declares route binding that contradicts the application's route table.
 *
 * The {@see \Cline\OpenApi\Laravel\Routing\RouteBindingResolver} validates that every
 * vendor extension declared on an endpoint (`x-route-name`, `x-controller`,
 * `x-controller-method`, `x-request-handler`) matches the route table entry at document
 * generation time. This exception surfaces mismatches early so they cannot go undetected
 * in a production document.
 */
final class RouteBindingException extends RuntimeException
{
    /**
     * Create an exception for a route name that does not exist in the route table.
     *
     * @param string $routeName The `x-route-name` value that could not be resolved.
     * @return self
     */
    public static function forMissingRoute(string $routeName): self
    {
        return new self(sprintf('OpenAPI route binding failed. Route [%s] was not found.', $routeName));
    }

    /**
     * Create an exception when no route in the table matches the declared controller and method.
     *
     * @param string $controller The `x-controller` class-string that was not found.
     * @param string $method     The `x-controller-method` that was not found.
     * @return self
     */
    public static function forMissingController(string $controller, string $method): self
    {
        return new self(sprintf('OpenAPI route binding failed. Controller [%s@%s] was not found in the route table.', $controller, $method));
    }

    /**
     * Create an exception when a named route resolves to a different controller than declared.
     *
     * @param string $routeName          The `x-route-name` that was resolved.
     * @param string $expectedController The `x-controller` declared in the specification.
     * @param string $actualController   The controller that the route actually resolves to.
     * @return self
     */
    public static function forControllerMismatch(string $routeName, string $expectedController, string $actualController): self
    {
        return new self(sprintf('OpenAPI route binding failed. Route [%s] resolves to controller [%s] but the specification declared [%s].', $routeName, $actualController, $expectedController));
    }

    /**
     * Create an exception when a route resolves to a different controller method than declared.
     *
     * @param string $routeName       The `x-route-name` that was resolved.
     * @param string $expectedMethod  The `x-controller-method` declared in the specification.
     * @param string $actualMethod    The controller method that the route actually resolves to.
     * @return self
     */
    public static function forMethodMismatch(string $routeName, string $expectedMethod, string $actualMethod): self
    {
        return new self(sprintf('OpenAPI route binding failed. Route [%s] resolves to controller method [%s] but the specification declared [%s].', $routeName, $actualMethod, $expectedMethod));
    }

    /**
     * Create an exception when the declared `x-request-handler` does not match the controller's type-hinted request.
     *
     * @param string $controller      Controller class name.
     * @param string $method          Controller method name.
     * @param string $expectedRequest The `x-request-handler` declared in the specification.
     * @param string $actualRequest   The first non-builtin parameter type found in the method signature.
     * @return self
     */
    public static function forRequestHandlerMismatch(
        string $controller,
        string $method,
        string $expectedRequest,
        string $actualRequest,
    ): self {
        return new self(sprintf('OpenAPI route binding failed. Controller [%s@%s] expects request [%s] but the specification declared [%s].', $controller, $method, $actualRequest, $expectedRequest));
    }

    /**
     * Create an exception when the declared controller method does not exist on the class.
     *
     * @param string $controller Controller class name.
     * @param string $method     Method name that does not exist on the controller.
     * @return self
     */
    public static function forMissingControllerMethod(string $controller, string $method): self
    {
        return new self(sprintf('OpenAPI route binding failed. Controller method [%s@%s] does not exist.', $controller, $method));
    }
}
