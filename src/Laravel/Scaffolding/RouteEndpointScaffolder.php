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
 * Generates scaffolded OpenAPI endpoint specification classes from registered Laravel routes.
 *
 * Introspects the application's route collection and, for each named route that matches the configured filters, writes
 * a concrete `AbstractGeneratedEndpointSpecification` subclass to disk. It also writes two registry files — one
 * listing all generated endpoint classes and one containing all extracted request body schemas — so the `Generator`
 * can pick them up automatically during document generation.
 *
 * Route-to-endpoint mapping uses the route name as the primary identifier. Controller docblocks are reflected to
 * populate operation summaries and descriptions. FormRequest classes attached to the controller action drive schema
 * extraction: GET/DELETE routes yield query parameters; all other methods yield a request body schema.
 *
 * Configuration is read from the `openapi.scaffold.*` config keys, with sensible defaults pointing to
 * `app/OpenApi/Generated` in the application root.
 *
 * @psalm-immutable
 */
final readonly class RouteEndpointScaffolder
{
    /**
     * Create a new scaffolder instance.
     *
     * @param Router                     $router          The Laravel router used to enumerate all
     *                                                    registered application routes during scaffolding.
     * @param Repository                 $config          The application config repository, read for
     *                                                    all `openapi.scaffold.*` configuration values
     *                                                    that control output paths, namespaces, and filters.
     * @param FormRequestSchemaExtractor $schemaExtractor Service that extracts OpenAPI schema and query
     *                                                    parameter definitions from a FormRequest class
     *                                                    using its validation rules.
     */
    public function __construct(
        private Router $router,
        private Repository $config,
        private FormRequestSchemaExtractor $schemaExtractor,
    ) {}

    /**
     * Run the scaffolding process and write all generated files to disk.
     *
     * Iterates over every route that passes the configured name prefix and pattern filters, generates a PHP source file
     * for each one's endpoint specification class, then writes a consolidated endpoint registry class and a schema
     * registry class. Existing files at the target paths are overwritten unconditionally. The output directory is
     * created when it does not already exist.
     *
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
     * Read and normalise scaffold configuration from the application config repository.
     *
     * All values are sourced from the `openapi.scaffold.*` config keys. Missing or non-string values are replaced with
     * documented defaults so the rest of the class can rely on a fully-typed, well-formed array.
     *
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
     * Return the filtered and sorted list of routes that should have scaffolded endpoints.
     *
     * Routes without a name, or whose name does not satisfy the configured prefix or regex pattern, are excluded. The
     * remaining routes are sorted alphabetically by name so that generated file content is deterministic across runs.
     *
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
     * Build the complete definition array for a single route's endpoint specification.
     *
     * Reflects the controller class and method to discover any attached FormRequest type, then delegates to the schema
     * extractor for query parameters (GET/DELETE) or a request body schema (all other methods). Controller docblocks
     * supply the summary and description when available; route name conventions provide fallback values.
     *
     * @param  Route                $route              The route being processed.
     * @param  string               $requestContentType The MIME type used for request body media objects,
     *                                                  e.g. `'application/json'`.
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

    /**
     * Derive the StudlyCaps endpoint class name from a route name.
     *
     * Splits the route name on underscores, title-cases each segment, and appends `OpenApiEndpointSpecification`. For
     * example, `api_customers_create` becomes `ApiCustomersCreateOpenApiEndpointSpecification`.
     *
     * @param  string $routeName The snake_case route name.
     * @return string The fully-derived class short name.
     */
    private function endpointClassName(string $routeName): string
    {
        $parts = array_values(array_filter(explode('_', $routeName), static fn (string $part): bool => $part !== ''));
        $studly = array_map(static fn (string $part): string => ucfirst(mb_strtolower($part)), $parts);

        return implode('', $studly).'OpenApiEndpointSpecification';
    }

    /**
     * Derive the operation summary for a route.
     *
     * Uses the first sentence of the controller class docblock when available. Falls back to a convention-based
     * headline derived from the route name: known CRUD suffixes (`list`, `show`, `create`, `patch`, `update`, `delete`)
     * are extracted as leading verbs, and the remaining segments form the resource name in title case.
     *
     * @param  string $routeName  The snake_case route name.
     * @param  string $controller Fully-qualified controller class name to reflect for a docblock summary.
     * @return string A concise, human-readable operation summary.
     */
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

    /**
     * Derive the operation description for a route.
     *
     * Returns the full cleaned text of the controller docblock when present. Falls back to the operation summary
     * followed by a period, ensuring the field is never empty.
     *
     * @param  string $controller Fully-qualified controller class name to reflect.
     * @param  string $summary    The already-computed summary used as a fallback value.
     * @return string A human-readable operation description.
     */
    private function description(string $controller, string $summary): string
    {
        return $this->docblockDescription($controller) ?? ($summary.'.');
    }

    /**
     * Derive the OpenAPI tag name for a route from its name.
     *
     * Strips the leading `api` segment and any trailing CRUD verb segment, then converts the remaining parts to a
     * title-cased headline. For example, `api_customers_create` yields `'Customers'`.
     *
     * @param  string $routeName The snake_case route name.
     * @return string The title-cased tag name.
     */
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
     * Reflect a controller method and return the class name of its first FormRequest parameter.
     *
     * Iterates over the method's parameters looking for the first type-hinted argument that extends
     * `Illuminate\Foundation\Http\FormRequest`. Returns `null` when the controller class cannot be reflected or no
     * FormRequest parameter is found.
     *
     * @param  string                         $controller       Fully-qualified controller class name.
     * @param  string                         $controllerMethod The method name to inspect (defaults to `__invoke` for
     *                                                          single-action controllers).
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
     * Extract the parameter names embedded in the route's URI pattern.
     *
     * Parses `{param}` and `{param?}` placeholders from the URI, strips the optional `?` marker, and returns the bare
     * names. For example, `/customers/{customer_id}/orders/{id}` yields `['customer_id', 'id']`.
     *
     * @param  Route        $route The route whose URI is parsed.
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
     * Build OpenAPI Parameter Object definitions for a list of path parameter names.
     *
     * Each parameter is marked as required with a `string` schema type, which is the correct default for URI path
     * segments. Descriptions are generated from the parameter name by converting underscores to spaces and applying
     * title case.
     *
     * @param  list<string>               $pathParameterNames Parameter names extracted from the route URI.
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

    /**
     * Determine the HTTP success status code string for a route.
     *
     * Returns `'204'` for DELETE operations (no response body), `'201'` for POST operations whose route name ends with
     * `_create` (resource creation), and `'200'` for everything else.
     *
     * @param  string $method    The primary HTTP method in uppercase (e.g. `'GET'`, `'POST'`).
     * @param  string $routeName The snake_case route name used to detect creation routes.
     * @return string The HTTP status code as a string (e.g. `'200'`, `'201'`, `'204'`).
     */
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

    /**
     * Return the human-readable description for the success response of a route.
     *
     * Applies the same HTTP method and route name conventions as `successStatus()` to produce a consistent description
     * string that is included in the generated endpoint class.
     *
     * @param  string $method    The primary HTTP method in uppercase.
     * @param  string $routeName The snake_case route name.
     * @return string A short description of the successful response.
     */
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

    /**
     * Return the primary HTTP method for a route, ignoring meta-methods.
     *
     * `HEAD` and `OPTIONS` are excluded because they are automatically appended by Laravel and do not represent
     * meaningful API operations. Falls back to `'GET'` when no semantic method is registered, which should not occur in
     * practice.
     *
     * @param  Route  $route The route to inspect.
     * @return string The primary HTTP method in uppercase (e.g. `'GET'`, `'POST'`, `'DELETE'`).
     */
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

    /**
     * Extract the first sentence of a class's PHPDoc block as a summary string.
     *
     * Strips the comment delimiters and leading asterisks, splits on blank lines to isolate the first paragraph, and
     * then extracts up to the first sentence-ending punctuation (`'.'`, `'!'`, `'?'`). Returns `null` when the class
     * does not exist, has no docblock, or the docblock contains only tag lines.
     *
     * @param  string      $className Fully-qualified class name to reflect.
     * @return null|string The extracted summary sentence, or `null` when unavailable.
     */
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

    /**
     * Extract the full description text from a class's PHPDoc block.
     *
     * Strips comment delimiters, asterisks, and all `@tag` lines, then collapses internal whitespace to single spaces.
     * Returns `null` when the class does not exist, has no docblock, or the docblock contains only tags.
     *
     * @param  string      $className Fully-qualified class name to reflect.
     * @return null|string The cleaned description text, or `null` when unavailable.
     */
    private function docblockDescription(string $className): ?string
    {
        $docComment = $this->rawDocComment($className);

        if ($docComment === null) {
            return null;
        }

        $description = $this->cleanDocComment($docComment);

        return $description !== '' ? (preg_replace('/\s+/', ' ', $description) ?? $description) : null;
    }

    /**
     * Return the raw PHPDoc comment string for a class, or `null` when unavailable.
     *
     * @param  string      $className Fully-qualified class name to reflect.
     * @return null|string The raw `/** ... * /` string, or `null` when the class does not
     *                     exist or has no doc comment attached.
     */
    private function rawDocComment(string $className): ?string
    {
        if (!class_exists($className)) {
            return null;
        }

        $reflection = new ReflectionClass($className);
        $docComment = $reflection->getDocComment();

        return is_string($docComment) && $docComment !== '' ? $docComment : null;
    }

    /**
     * Strip PHPDoc comment delimiters and return plain description text.
     *
     * Removes the opening `/**` and closing `* /` markers, trims leading asterisks from each line, and drops any lines
     * that start with a PHPDoc `@tag`. The result is suitable for use as an operation summary or description string.
     *
     * @param  string $docComment The raw PHPDoc comment string.
     * @return string The cleaned, tag-free description text.
     */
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
     * Render the PHP source for a single generated endpoint specification class.
     *
     * Produces a `final class` that extends `AbstractGeneratedEndpointSpecification`, including sorted `use` imports
     * for the controller and optional request handler, and a `definition()` method returning the populated definition
     * array. The `request_schema_definition` key is stripped before rendering because schema definitions are written to
     * the separate schema registry file.
     *
     * @param  string               $className  The short class name (without namespace) to generate.
     * @param  array<string, mixed> $definition The route definition array produced by `routeDefinition()`.
     * @return string               The complete PHP source file contents.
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
     * Render the PHP source for the generated endpoint registry class.
     *
     * The registry implements `GeneratedEndpointRegistryInterface` and exposes a static `classes()` method returning
     * every scaffolded endpoint class name. Import statements are sorted alphabetically to ensure deterministic output.
     *
     * @param  string                                             $baseNamespace   The PHP namespace for the generated registry class.
     * @param  string                                             $className       The short class name of the registry.
     * @param  list<class-string<EndpointSpecificationInterface>> $endpointClasses Fully-qualified class names of all generated endpoint specifications.
     * @return string                                             The complete PHP source file contents.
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
     * Render the PHP source for the generated schema registry class.
     *
     * The registry implements `GeneratedSchemaRegistryInterface` and exposes a static `schemas()` method returning all
     * extracted request body schema definitions keyed by schema name.
     *
     * @param  string                              $baseNamespace  The PHP namespace for the generated registry class.
     * @param  string                              $className      The short class name of the registry.
     * @param  array<string, array<string, mixed>> $requestSchemas Map of schema name to OpenAPI Schema Object definition arrays.
     * @return string                              The complete PHP source file contents.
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
     * Serialize an associative array to a PHP array literal string.
     *
     * Values whose string key matches a key in `$replacements` are emitted verbatim (e.g. `'MyClass::class'`) rather
     * than as quoted strings, allowing class constant references to appear correctly in generated source code.
     *
     * @param  array<string, mixed>  $array        The array to export.
     * @param  array<string, string> $replacements Map of array keys to literal PHP expressions
     *                                             that replace the key's value in the output.
     * @return string                A PHP array literal (e.g. `['key' => 'value']`).
     */
    private function exportArray(array $array, array $replacements = []): string
    {
        return $this->exportValue($array, $replacements);
    }

    /**
     * Wrap a PHP array literal export in a `return` statement and apply indentation.
     *
     * @param  string $export      A PHP array literal string as produced by `exportArray()`.
     * @param  int    $indentation Number of leading spaces to prepend to every line.
     * @return string The indented `return $export;` statement.
     */
    private function renderReturnArray(string $export, int $indentation): string
    {
        return $this->indent('return '.$export.';', $indentation);
    }

    /**
     * Prefix every non-empty line of a multi-line string with a fixed number of spaces.
     *
     * @param  string $content     The multi-line string to indent.
     * @param  int    $indentation Number of leading spaces to prepend to each non-empty line.
     * @return string The indented string.
     */
    private function indent(string $content, int $indentation): string
    {
        $prefix = str_repeat(' ', $indentation);

        return implode("\n", array_map(
            static fn (string $line): string => $line === '' ? $line : $prefix.$line,
            explode("\n", $content),
        ));
    }

    /**
     * Join a list of lines into a newline-delimited block, returning an empty string for empty input.
     *
     * Used to render import statement blocks into generated PHP source files without leaving a trailing blank line when
     * there are no imports.
     *
     * @param  list<string> $lines The lines to join.
     * @return string       The joined block, or an empty string when `$lines` is empty.
     */
    private function prefixedBlock(array $lines): string
    {
        if ($lines === []) {
            return '';
        }

        return implode("\n", $lines);
    }

    /**
     * Return the unqualified class name from a fully-qualified class name string.
     *
     * @param  string $className A fully-qualified or short class name.
     * @return string The short name after the last `\` separator.
     */
    private function shortClassName(string $className): string
    {
        $segments = explode('\\', mb_trim($className, '\\'));

        return $segments[count($segments) - 1] ?? $className;
    }

    /**
     * Convert a string to title case, normalising separators to spaces.
     *
     * Replaces underscores, hyphens, and dots with spaces, collapses multiple consecutive spaces, and title-cases each
     * word. For example, `'customer_order'` becomes `'Customer Order'`.
     *
     * @param  string $value The raw string to convert.
     * @return string The title-cased headline, or an empty string when input is blank.
     */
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
     * Recursively serialize a PHP value to a PHP literal string.
     *
     * Supports arrays (delegated to `exportPhpArray()`), strings (single-quoted with proper escaping), integers,
     * floats, booleans, and `null`. When `$key` matches a key in `$replacements` and the value is a non-empty string,
     * the replacement expression is used verbatim (e.g. to emit `MyClass::class`).
     *
     * @param  mixed                 $value        The value to serialize.
     * @param  array<string, string> $replacements Map of array key names to literal PHP expressions.
     * @param  null|string           $key          The array key associated with this value, used to
     *                                             look up replacements.
     * @param  int                   $depth        Current recursion depth, used to compute indentation.
     * @return string                A PHP literal expression representing the value.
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
     * Serialize a PHP array to a formatted, multi-line PHP array literal.
     *
     * Each key-value pair is rendered on its own indented line with a trailing comma, at an indentation level
     * determined by `$depth`. Integer keys are emitted without quotes; string keys are single-quoted with proper
     * escaping. Returns `'[]'` for empty arrays.
     *
     * @param  array<array-key, mixed> $value        The array to serialize.
     * @param  array<string, string>   $replacements Map of key names to literal PHP expressions,
     *                                               forwarded to `exportValue()` for each element.
     * @param  int                     $depth        Current recursion depth controlling indentation width.
     * @return string                  A formatted PHP array literal string.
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
