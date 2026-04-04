<?php declare(strict_types=1);

namespace Cline\OpenApi\Laravel\Routing;

use Illuminate\Routing\Route;

/**
 * @psalm-immutable
 */
final readonly class ResolvedRoute
{
    public function __construct(
        public Route $route,
        public string $path,
        public string $method,
        public ?string $name,
        public string $controller,
        public string $controllerMethod,
    ) {}
}
