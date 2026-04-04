<?php declare(strict_types=1);

namespace Cline\OpenApi\Laravel\Scaffolding;

use Cline\OpenApi\Builders\EndpointBuilder;
use Cline\OpenApi\Enums\ParameterLocation;
use Cline\OpenApi\OpenApi;

use function array_filter;
use function array_values;
use function is_array;
use function is_bool;
use function is_string;

final class GeneratedEndpointDescriber
{
    /**
     * @param array<string, mixed> $definition
     */
    public static function describe(EndpointBuilder $endpoint, array $definition): EndpointBuilder
    {
        $routeName = is_string($definition['route_name'] ?? null) ? $definition['route_name'] : 'route';
        $controller = is_string($definition['controller'] ?? null) ? $definition['controller'] : 'stdClass';
        $operationId = is_string($definition['operation_id'] ?? null) ? $definition['operation_id'] : $routeName;
        $summary = is_string($definition['summary'] ?? null) ? $definition['summary'] : $operationId;

        $endpoint
            ->routeName($routeName)
            ->controller($controller)
            ->operationId($operationId)
            ->summary($summary);

        if (is_string($definition['controller_method'] ?? null) && $definition['controller_method'] !== '') {
            $endpoint->controllerMethod($definition['controller_method']);
        }

        if (is_string($definition['request_handler'] ?? null) && $definition['request_handler'] !== '') {
            $endpoint->requestHandler($definition['request_handler']);
        }

        if (is_string($definition['description'] ?? null) && $definition['description'] !== '') {
            $endpoint->description($definition['description']);
        }

        foreach (self::tags($definition) as $tag) {
            $endpoint->tag($tag);
        }

        foreach (self::parameterDefinitions($definition, 'path_parameters') as $parameter) {
            $name = is_string($parameter['name'] ?? null) ? $parameter['name'] : 'parameter';

            $endpoint->parameterObject(
                OpenApi::parameter($name, ParameterLocation::Path)
                    ->merge($parameter),
            );
        }

        foreach (self::parameterDefinitions($definition, 'query_parameters') as $parameter) {
            $name = is_string($parameter['name'] ?? null) ? $parameter['name'] : 'parameter';

            $endpoint->parameterObject(
                OpenApi::parameter($name, ParameterLocation::Query)
                    ->merge($parameter),
            );
        }

        $requestSchema = $definition['request_schema'] ?? null;
        $requestContentType = is_string($definition['request_content_type'] ?? null)
            ? $definition['request_content_type']
            : 'application/json';

        if (is_string($requestSchema) && $requestSchema !== '') {
            $endpoint->requestBody(
                OpenApi::requestBody()
                    ->required(self::requestBodyRequired($definition))
                    ->jsonContent(
                        OpenApi::ref($requestSchema),
                        $requestContentType,
                    ),
            );
        }

        $successStatus = is_string($definition['success_status'] ?? null)
            ? $definition['success_status']
            : '200';
        $successDescription = is_string($definition['success_description'] ?? null)
            ? $definition['success_description']
            : 'Successful operation.';

        $endpoint->response($successStatus, OpenApi::response($successDescription));

        if (is_array($definition['operation_fragment'] ?? null)) {
            /** @var array<string, mixed> $operationFragment */
            $operationFragment = $definition['operation_fragment'];
            $endpoint->merge($operationFragment);
        }

        return $endpoint;
    }

    /**
     * @param  array<string, mixed> $definition
     * @return list<string>
     */
    private static function tags(array $definition): array
    {
        $tags = $definition['tags'] ?? [];

        return is_array($tags) ? array_values(array_filter($tags, is_string(...))) : [];
    }

    /**
     * @param  array<string, mixed>       $definition
     * @return list<array<string, mixed>>
     */
    private static function parameterDefinitions(array $definition, string $key): array
    {
        $parameters = $definition[$key] ?? [];

        if (!is_array($parameters)) {
            return [];
        }

        $normalized = [];

        foreach ($parameters as $parameter) {
            if (!is_array($parameter)) {
                continue;
            }

            /** @var array<string, mixed> $parameter */
            $normalized[] = $parameter;
        }

        return $normalized;
    }

    /**
     * @param array<string, mixed> $definition
     */
    private static function requestBodyRequired(array $definition): bool
    {
        return !is_bool($definition['request_body_required'] ?? null)
            || $definition['request_body_required'];
    }
}
