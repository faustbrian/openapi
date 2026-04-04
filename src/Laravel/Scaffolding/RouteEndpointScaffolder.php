<?php declare(strict_types=1);

namespace Cline\OpenApi\Laravel\Scaffolding;

use Cline\OpenApi\Contracts\EndpointSpecificationInterface;
use Illuminate\Contracts\Config\Repository;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Routing\Route;
use Illuminate\Routing\Router;
use ReflectionClass;
use ReflectionException;
use ReflectionMethod;
use ReflectionNamedType;

use function array_filter;
use function array_key_exists;
use function array_map;
use function array_pop;
use function array_values;
use function base_path;
use function class_basename;
use function class_exists;
use function count;
use function explode;
use function file_put_contents;
use function implode;
use function in_array;
use function is_a;
use function is_array;
use function is_bool;
use function is_dir;
use function is_float;
use function is_int;
use function is_string;
use function ksort;
use function mb_ltrim;
use function mb_rtrim;
use function mb_strtolower;
use function mb_trim;
use function mkdir;
use function preg_match;
use function preg_match_all;
use function preg_replace;
use function preg_split;
use function str_contains;
use function str_ends_with;
use function str_repeat;
use function str_replace;
use function str_starts_with;
use function strcmp;
use function ucfirst;
use function usort;

/**
 * @psalm-immutable
 */
final readonly class RouteEndpointScaffolder
{
    public function __construct(
        private Router $router,
        private Repository $config,
        private FormRequestSchemaExtractor $schemaExtractor,
    ) {}

    /**
     * @return array{
     *     endpoint_count: int,
     *     schema_count: int,
     *     endpoint_registry_path: string,
     *     schema_registry_path: string
     * }
     */
    public function generate(): array
    {
        $config = $this->scaffoldConfig();
        $outputPath = $config['output_path'];
        $endpointDirectory = $outputPath.'/Endpoints';
        $endpointRegistryPath = $outputPath.'/'.$config['endpoint_registry_short_name'].'.php';
        $schemaRegistryPath = $outputPath.'/'.$config['schema_registry_short_name'].'.php';

        if (!is_dir($endpointDirectory)) {
            mkdir($endpointDirectory, 0o755, true);
        }

        /** @var list<class-string<EndpointSpecificationInterface>> $endpointClasses */
        $endpointClasses = [];

        /** @var array<string, array<string, mixed>> $requestSchemas */
        $requestSchemas = [];

        foreach ($this->routesToScaffold() as $route) {
            $definition = $this->routeDefinition($route, $config['request_content_type']);
            $routeName = $definition['route_name'] ?? null;

            if (!is_string($routeName)) {
                continue;
            }

            if ($routeName === '') {
                continue;
            }

            $className = $this->endpointClassName($routeName);

            /** @var class-string<EndpointSpecificationInterface> $endpointClass */
            $endpointClass = $config['endpoint_namespace'].'\\'.$className;
            $endpointClasses[] = $endpointClass;

            file_put_contents(
                $endpointDirectory.'/'.$className.'.php',
                $this->renderEndpointClass($className, $definition),
            );

            $requestSchemaName = $definition['request_schema'] ?? null;
            $requestSchemaDefinition = $definition['request_schema_definition'] ?? null;

            if (!is_string($requestSchemaName)) {
                continue;
            }

            if ($requestSchemaName === '') {
                continue;
            }

            if (!is_array($requestSchemaDefinition)) {
                continue;
            }

            /** @var array<string, mixed> $requestSchemaDefinition */
            $requestSchemas[$requestSchemaName] = $requestSchemaDefinition;
        }

        usort($endpointClasses, strcmp(...));
        ksort($requestSchemas);

        file_put_contents(
            $endpointRegistryPath,
            $this->renderEndpointRegistry($config['base_namespace'], $config['endpoint_registry_short_name'], $endpointClasses),
        );
        file_put_contents(
            $schemaRegistryPath,
            $this->renderSchemaRegistry($config['base_namespace'], $config['schema_registry_short_name'], $requestSchemas),
        );

        return [
            'endpoint_count' => count($endpointClasses),
            'schema_count' => count($requestSchemas),
            'endpoint_registry_path' => $endpointRegistryPath,
            'schema_registry_path' => $schemaRegistryPath,
        ];
    }

    /**
     * @return array{
     *     output_path: string,
     *     base_namespace: string,
     *     endpoint_namespace: string,
     *     endpoint_registry_short_name: string,
     *     schema_registry_short_name: string,
     *     route_name_prefix: string,
     *     route_name_pattern: string,
     *     request_content_type: string
     * }
     */
    private function scaffoldConfig(): array
    {
        $outputPathConfig = $this->config->get('openapi.scaffold.output_path', base_path('app/OpenApi/Generated'));
        $baseNamespaceConfig = $this->config->get('openapi.scaffold.base_namespace', 'App\\OpenApi\\Generated');
        $baseNamespace = is_string($baseNamespaceConfig) ? mb_trim($baseNamespaceConfig, '\\') : 'App\\OpenApi\\Generated';
        $endpointNamespaceConfig = $this->config->get('openapi.scaffold.endpoint_namespace', $baseNamespace.'\\Endpoints');
        $endpointRegistryClassConfig = $this->config->get('openapi.scaffold.endpoint_registry_class', $baseNamespace.'\\GeneratedOpenApiEndpointRegistry');
        $schemaRegistryClassConfig = $this->config->get('openapi.scaffold.schema_registry_class', $baseNamespace.'\\GeneratedOpenApiSchemaRegistry');
        $routeNamePrefixConfig = $this->config->get('openapi.scaffold.route_name_prefix', '');
        $routeNamePatternConfig = $this->config->get('openapi.scaffold.route_name_pattern', '');
        $requestContentTypeConfig = $this->config->get('openapi.scaffold.request_content_type', 'application/json');
        $outputPath = is_string($outputPathConfig) ? mb_rtrim($outputPathConfig, '/') : base_path('app/OpenApi/Generated');
        $endpointNamespace = is_string($endpointNamespaceConfig) ? mb_trim($endpointNamespaceConfig, '\\') : $baseNamespace.'\\Endpoints';
        $endpointRegistryClass = is_string($endpointRegistryClassConfig) ? $endpointRegistryClassConfig : 'GeneratedOpenApiEndpointRegistry';
        $schemaRegistryClass = is_string($schemaRegistryClassConfig) ? $schemaRegistryClassConfig : 'GeneratedOpenApiSchemaRegistry';
        $routeNamePrefix = is_string($routeNamePrefixConfig) ? $routeNamePrefixConfig : '';
        $routeNamePattern = is_string($routeNamePatternConfig) ? $routeNamePatternConfig : '';
        $requestContentType = is_string($requestContentTypeConfig) && $requestContentTypeConfig !== ''
            ? $requestContentTypeConfig
            : 'application/json';

        return [
            'output_path' => $outputPath,
            'base_namespace' => $baseNamespace,
            'endpoint_namespace' => $endpointNamespace,
            'endpoint_registry_short_name' => $this->shortClassName($endpointRegistryClass),
            'schema_registry_short_name' => $this->shortClassName($schemaRegistryClass),
            'route_name_prefix' => $routeNamePrefix,
            'route_name_pattern' => $routeNamePattern,
            'request_content_type' => $requestContentType,
        ];
    }

    /**
     * @return list<Route>
     */
    private function routesToScaffold(): array
    {
        /** @var array<int, Route> $routes */
        $routes = $this->router->getRoutes()->getRoutes();
        $config = $this->scaffoldConfig();
        $routeNamePrefix = $config['route_name_prefix'];
        $routeNamePattern = $config['route_name_pattern'];

        $routes = array_values(array_filter(
            $routes,
            static function (Route $route) use ($routeNamePrefix, $routeNamePattern): bool {
                $routeName = $route->getName();

                if (!is_string($routeName) || $routeName === '') {
                    return false;
                }

                if ($routeNamePrefix !== '' && !str_starts_with($routeName, $routeNamePrefix)) {
                    return false;
                }

                if ($routeNamePattern !== '' && preg_match($routeNamePattern, $routeName) !== 1) {
                    return false;
                }

                return true;
            },
        ));

        usort($routes, static fn (Route $left, Route $right): int => (string) $left->getName() <=> (string) $right->getName());

        return $routes;
    }

    /**
     * @return array<string, mixed>
     */
    private function routeDefinition(Route $route, string $requestContentType): array
    {
        $routeName = $route->getName();

        if (!is_string($routeName) || $routeName === '') {
            $routeName = 'route';
        }

        $controller = (string) $route->getActionName();
        $controllerMethod = '__invoke';

        if (str_contains($controller, '@')) {
            [$controller, $controllerMethod] = explode('@', $controller, 2);
        }

        $requestHandler = $this->requestHandler($controller, $controllerMethod);
        $method = $this->primaryMethod($route);
        $queryParameters = [];
        $requestSchemaName = null;
        $requestSchemaDefinition = null;

        if ($requestHandler !== null) {
            if (in_array($method, ['GET', 'DELETE'], true)) {
                $queryParameters = $this->schemaExtractor->queryParameters($requestHandler);
            } else {
                $extracted = $this->schemaExtractor->extract($requestHandler);
                $requestSchemaName = $extracted['name'];
                $requestSchemaDefinition = $extracted['definition'];
            }
        }

        return [
            'route_name' => $routeName,
            'controller' => $controller,
            'controller_method' => $controllerMethod === '__invoke' ? null : $controllerMethod,
            'request_handler' => $requestHandler,
            'operation_id' => $routeName,
            'summary' => $this->summary($routeName, $controller),
            'description' => $this->description($controller, $this->summary($routeName, $controller)),
            'tags' => [$this->tag($routeName)],
            'path_parameters' => $this->pathParameters($this->pathParameterNames($route)),
            'query_parameters' => $queryParameters,
            'request_schema' => $requestSchemaName,
            'request_schema_definition' => $requestSchemaDefinition,
            'request_body_required' => $requestSchemaDefinition !== null,
            'request_content_type' => $requestContentType,
            'success_status' => $this->successStatus($method, $routeName),
            'success_description' => $this->successDescription($method, $routeName),
        ];
    }

    private function endpointClassName(string $routeName): string
    {
        $parts = array_values(array_filter(explode('_', $routeName), static fn (string $part): bool => $part !== ''));
        $studly = array_map(static fn (string $part): string => ucfirst(mb_strtolower($part)), $parts);

        return implode('', $studly).'OpenApiEndpointSpecification';
    }

    private function summary(string $routeName, string $controller): string
    {
        $docSummary = $this->docblockSummary($controller);

        if ($docSummary !== null) {
            return $docSummary;
        }

        $parts = array_values(array_filter(explode('_', $routeName), static fn (string $part): bool => $part !== 'api'));
        $last = $parts[count($parts) - 1] ?? null;

        if (is_string($last) && in_array($last, ['list', 'show', 'create', 'patch', 'delete', 'update'], true)) {
            array_pop($parts);

            $verb = match ($last) {
                'list' => 'List',
                'show' => 'Show',
                'create' => 'Create',
                'patch', 'update' => 'Update',
                default => 'Delete',
            };

            return mb_trim($verb.' '.$this->headline(implode(' ', $parts)));
        }

        return $this->headline(str_replace('_', ' ', $routeName));
    }

    private function description(string $controller, string $summary): string
    {
        return $this->docblockDescription($controller) ?? ($summary.'.');
    }

    private function tag(string $routeName): string
    {
        $parts = array_values(array_filter(explode('_', $routeName), static fn (string $part): bool => $part !== 'api'));
        $last = $parts[count($parts) - 1] ?? null;

        if (is_string($last) && in_array($last, ['list', 'show', 'create', 'patch', 'delete', 'update'], true)) {
            array_pop($parts);
        }

        return $this->headline(implode(' ', $parts));
    }

    /**
     * @return null|class-string<FormRequest>
     */
    private function requestHandler(string $controller, string $controllerMethod): ?string
    {
        try {
            $reflection = new ReflectionMethod($controller, $controllerMethod);
        } catch (ReflectionException) {
            return null;
        }

        foreach ($reflection->getParameters() as $parameter) {
            $type = $parameter->getType();

            if (!$type instanceof ReflectionNamedType) {
                continue;
            }

            if ($type->isBuiltin()) {
                continue;
            }

            $typeName = $type->getName();

            if (!is_a($typeName, FormRequest::class, true)) {
                continue;
            }

            return $typeName;
        }

        return null;
    }

    /**
     * @return list<string>
     */
    private function pathParameterNames(Route $route): array
    {
        preg_match_all('/\{([^}]+)\}/', $route->uri(), $matches);

        return array_map(
            static fn (string $match): string => mb_trim(str_replace('?', '', $match)),
            $matches[1],
        );
    }

    /**
     * @param  list<string>               $pathParameterNames
     * @return list<array<string, mixed>>
     */
    private function pathParameters(array $pathParameterNames): array
    {
        return array_map(
            fn (string $name): array => [
                'name' => $name,
                'in' => 'path',
                'required' => true,
                'description' => $this->headline(str_replace('_', ' ', $name)).' route parameter.',
                'schema' => ['type' => 'string'],
            ],
            $pathParameterNames,
        );
    }

    private function successStatus(string $method, string $routeName): string
    {
        if ($method === 'DELETE') {
            return '204';
        }

        if ($method === 'POST' && str_ends_with($routeName, '_create')) {
            return '201';
        }

        return '200';
    }

    private function successDescription(string $method, string $routeName): string
    {
        if ($method === 'DELETE') {
            return 'Successful operation with no response body.';
        }

        if ($method === 'POST' && str_ends_with($routeName, '_create')) {
            return 'Resource created successfully.';
        }

        return 'Successful operation.';
    }

    private function primaryMethod(Route $route): string
    {
        foreach ($route->methods() as $method) {
            if (!is_string($method)) {
                continue;
            }

            if (in_array($method, ['HEAD', 'OPTIONS'], true)) {
                continue;
            }

            return $method;
        }

        return 'GET';
    }

    private function docblockSummary(string $className): ?string
    {
        $docComment = $this->rawDocComment($className);

        if ($docComment === null) {
            return null;
        }

        $description = $this->cleanDocComment($docComment);
        $paragraphs = preg_split("/\n\\s*\n/", $description);
        $firstParagraph = is_array($paragraphs) ? mb_trim((string) ($paragraphs[0] ?? '')) : '';

        if ($firstParagraph === '') {
            return null;
        }

        $firstParagraph = preg_replace('/\s+/', ' ', $firstParagraph) ?? $firstParagraph;

        if (preg_match('/^.*?[.!?](?:\s|$)/', $firstParagraph, $matches) === 1) {
            $sentence = mb_trim($matches[0]);

            return $sentence !== '' ? $sentence : $firstParagraph;
        }

        return $firstParagraph;
    }

    private function docblockDescription(string $className): ?string
    {
        $docComment = $this->rawDocComment($className);

        if ($docComment === null) {
            return null;
        }

        $description = $this->cleanDocComment($docComment);

        return $description !== '' ? (preg_replace('/\s+/', ' ', $description) ?? $description) : null;
    }

    private function rawDocComment(string $className): ?string
    {
        if (!class_exists($className)) {
            return null;
        }

        $reflection = new ReflectionClass($className);
        $docComment = $reflection->getDocComment();

        return is_string($docComment) && $docComment !== '' ? $docComment : null;
    }

    private function cleanDocComment(string $docComment): string
    {
        $docComment = preg_replace('/^\/\*\*|\*\/$/m', '', $docComment) ?? $docComment;
        $lines = array_map(
            static fn (string $line): string => mb_trim(mb_ltrim(mb_trim($line), '*')),
            explode("\n", $docComment),
        );
        $lines = array_values(array_filter(
            $lines,
            static fn (string $line): bool => $line !== '' && !str_starts_with($line, '@'),
        ));

        return mb_trim(implode("\n", $lines));
    }

    /**
     * @param array<string, mixed> $definition
     */
    private function renderEndpointClass(string $className, array $definition): string
    {
        unset($definition['request_schema_definition']);

        $controller = $definition['controller'] ?? null;
        $requestHandler = $definition['request_handler'] ?? null;

        if (!is_string($controller) || $controller === '') {
            $controller = 'stdClass';
        }

        $imports = array_values(array_filter([
            'use '.$controller.';',
            is_string($requestHandler) && $requestHandler !== '' ? 'use '.$requestHandler.';' : null,
            'use '.AbstractGeneratedEndpointSpecification::class.';',
        ]));

        usort($imports, strcmp(...));
        $importBlock = implode("\n", $imports);
        $definitionExport = $this->exportArray($definition, [
            'controller' => class_basename($controller).'::class',
            'request_handler' => is_string($requestHandler) && $requestHandler !== ''
                ? class_basename($requestHandler).'::class'
                : 'null',
        ]);
        $definitionReturn = $this->renderReturnArray($definitionExport, 8);

        return <<<PHP
<?php declare(strict_types=1);

namespace {$this->scaffoldConfig()['endpoint_namespace']};

{$importBlock}

final class {$className} extends AbstractGeneratedEndpointSpecification
{
    protected function definition(): array
    {
{$definitionReturn}
    }
}

PHP;
    }

    /**
     * @param list<class-string<EndpointSpecificationInterface>> $endpointClasses
     */
    private function renderEndpointRegistry(string $baseNamespace, string $className, array $endpointClasses): string
    {
        $imports = array_map(static fn (string $class): string => 'use '.$class.';', $endpointClasses);
        usort($imports, strcmp(...));
        $classList = implode("\n", array_map(
            static fn (string $class): string => '            '.class_basename($class).'::class,',
            $endpointClasses,
        ));

        return <<<PHP
<?php declare(strict_types=1);

namespace {$baseNamespace};

use Cline\\OpenApi\\Contracts\\EndpointSpecificationInterface;
use Cline\\OpenApi\\Laravel\\Scaffolding\\GeneratedEndpointRegistryInterface;
{$this->prefixedBlock($imports)}

final class {$className} implements GeneratedEndpointRegistryInterface
{
    /**
     * @return list<class-string<EndpointSpecificationInterface>>
     */
    public static function classes(): array
    {
        return [
{$classList}
        ];
    }
}

PHP;
    }

    /**
     * @param array<string, array<string, mixed>> $requestSchemas
     */
    private function renderSchemaRegistry(string $baseNamespace, string $className, array $requestSchemas): string
    {
        $schemaReturn = $this->renderReturnArray($this->exportArray($requestSchemas), 8);

        return <<<PHP
<?php declare(strict_types=1);

namespace {$baseNamespace};

use Cline\\OpenApi\\Laravel\\Scaffolding\\GeneratedSchemaRegistryInterface;

final class {$className} implements GeneratedSchemaRegistryInterface
{
    /**
     * @return array<string, array<string, mixed>>
     */
    public static function schemas(): array
    {
{$schemaReturn}
    }
}

PHP;
    }

    /**
     * @param array<string, mixed>  $array
     * @param array<string, string> $replacements
     */
    private function exportArray(array $array, array $replacements = []): string
    {
        return $this->exportValue($array, $replacements);
    }

    private function renderReturnArray(string $export, int $indentation): string
    {
        return $this->indent('return '.$export.';', $indentation);
    }

    private function indent(string $content, int $indentation): string
    {
        $prefix = str_repeat(' ', $indentation);

        return implode("\n", array_map(
            static fn (string $line): string => $line === '' ? $line : $prefix.$line,
            explode("\n", $content),
        ));
    }

    /**
     * @param list<string> $lines
     */
    private function prefixedBlock(array $lines): string
    {
        if ($lines === []) {
            return '';
        }

        return implode("\n", $lines);
    }

    private function shortClassName(string $className): string
    {
        $segments = explode('\\', mb_trim($className, '\\'));

        return $segments[count($segments) - 1] ?? $className;
    }

    private function headline(string $value): string
    {
        $normalized = preg_replace('/[_\-.]+/', ' ', $value) ?? $value;
        $normalized = preg_replace('/\s+/', ' ', mb_trim($normalized)) ?? mb_trim($normalized);

        if ($normalized === '') {
            return '';
        }

        $words = explode(' ', mb_strtolower($normalized));
        $words = array_map(ucfirst(...), $words);

        return implode(' ', $words);
    }

    /**
     * @param array<string, string> $replacements
     */
    private function exportValue(mixed $value, array $replacements = [], ?string $key = null, int $depth = 0): string
    {
        if ($key !== null && array_key_exists($key, $replacements) && is_string($value) && $value !== '') {
            return $replacements[$key];
        }

        if (is_array($value)) {
            return $this->exportPhpArray($value, $replacements, $depth);
        }

        if (is_string($value)) {
            return "'".str_replace(['\\', "'"], ['\\\\', '\\\''], $value)."'";
        }

        if (is_int($value) || is_float($value)) {
            return (string) $value;
        }

        if (is_bool($value)) {
            return $value ? 'true' : 'false';
        }

        return 'null';
    }

    /**
     * @param array<array-key, mixed> $value
     * @param array<string, string>   $replacements
     */
    private function exportPhpArray(array $value, array $replacements, int $depth): string
    {
        if ($value === []) {
            return '[]';
        }

        $indent = str_repeat(' ', $depth * 4);
        $childIndent = str_repeat(' ', ($depth + 1) * 4);
        $lines = ['['];

        foreach ($value as $arrayKey => $arrayValue) {
            $exportedValue = $this->exportValue(
                $arrayValue,
                $replacements,
                is_string($arrayKey) ? $arrayKey : null,
                $depth + 1,
            );

            $exportedKey = is_int($arrayKey)
                ? (string) $arrayKey
                : "'".str_replace(['\\', "'"], ['\\\\', '\\\''], $arrayKey)."'";

            $lines[] = $childIndent.$exportedKey.' => '.$exportedValue.',';
        }

        $lines[] = $indent.']';

        return implode("\n", $lines);
    }
}
