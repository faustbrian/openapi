<?php declare(strict_types=1);

namespace Cline\OpenApi\Laravel\Exceptions;

use RuntimeException;

use function sprintf;

final class RouteBindingException extends RuntimeException
{
    public static function forMissingRoute(string $routeName): self
    {
        return new self(sprintf('OpenAPI route binding failed. Route [%s] was not found.', $routeName));
    }

    public static function forMissingController(string $controller, string $method): self
    {
        return new self(sprintf('OpenAPI route binding failed. Controller [%s@%s] was not found in the route table.', $controller, $method));
    }

    public static function forControllerMismatch(string $routeName, string $expectedController, string $actualController): self
    {
        return new self(sprintf('OpenAPI route binding failed. Route [%s] resolves to controller [%s] but the specification declared [%s].', $routeName, $actualController, $expectedController));
    }

    public static function forMethodMismatch(string $routeName, string $expectedMethod, string $actualMethod): self
    {
        return new self(sprintf('OpenAPI route binding failed. Route [%s] resolves to controller method [%s] but the specification declared [%s].', $routeName, $actualMethod, $expectedMethod));
    }

    public static function forRequestHandlerMismatch(
        string $controller,
        string $method,
        string $expectedRequest,
        string $actualRequest,
    ): self {
        return new self(sprintf('OpenAPI route binding failed. Controller [%s@%s] expects request [%s] but the specification declared [%s].', $controller, $method, $actualRequest, $expectedRequest));
    }

    public static function forMissingControllerMethod(string $controller, string $method): self
    {
        return new self(sprintf('OpenAPI route binding failed. Controller method [%s@%s] does not exist.', $controller, $method));
    }
}
