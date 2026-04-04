<?php declare(strict_types=1);

namespace Cline\OpenApi\Builders;

use Cline\OpenApi\Enums\ParameterLocation;
use Cline\OpenApi\Support\GeneratedComponents;

use function array_replace_recursive;
use function is_array;
use function is_string;
use function mb_strtolower;
use function sprintf;

/**
 * Fluent builder for a single API endpoint specification.
 *
 * Extends the standard OpenAPI Operation Object with vendor extension fields
 * (`x-controller`, `x-controller-method`, `x-route-name`, `x-request-handler`)
 * that the Laravel {@see \Cline\OpenApi\Laravel\OpenApiGenerator} uses to bind
 * the specification to an actual Laravel route for validation and path resolution.
 *
 * Used inside an {@see \Cline\OpenApi\Contracts\EndpointSpecificationInterface}
 * implementation, where the `describe` method receives a fresh instance and
 * returns it after configuration.
 *
 * ```php
 * public function describe(EndpointBuilder $endpoint): EndpointBuilder
 * {
 *     return $endpoint
 *         ->routeName('customers.show')
 *         ->operationId('customers.show')
 *         ->summary('Show a customer.')
 *         ->response('200', OpenApi::response('Successful operation.')->jsonContent(
 *             OpenApi::ref('CustomerResource')
 *         ));
 * }
 * ```
 */
final class EndpointBuilder
{
    /**
     * Accumulated operation definition fields, including vendor extensions.
     *
     * @var array<string, mixed>
     */
    private array $operation = [];

    /**
     * HTTP method for this endpoint, stored in lowercase.
     *
     * @var string
     */
    private string $method = 'get';

    /**
     * URL path template for this endpoint (e.g. `/customers/{id}`).
     *
     * @var string
     */
    private string $path = '/';

    /**
     * Schema components generated inline by response builders attached to this endpoint.
     *
     * @var GeneratedComponents
     */
    private GeneratedComponents $components;

    /**
     * Create a new endpoint builder with default GET method and root path.
     */
    public function __construct()
    {
        $this->components = new GeneratedComponents();
    }

    /**
     * Set the fully-qualified controller class name for Laravel route binding validation.
     *
     * Stored as the vendor extension `x-controller`. The Laravel generator uses this to
     * locate the matching route and validate that the specification matches the actual route.
     *
     * @param string $controller Fully-qualified class name (e.g. `App\Http\Controllers\CustomerController`).
     * @return self
     */
    public function controller(string $controller): self
    {
        $this->operation['x-controller'] = $controller;

        return $this;
    }

    /**
     * Set the controller method name for Laravel route binding validation.
     *
     * Stored as the vendor extension `x-controller-method`. Defaults to `__invoke`
     * when omitted, which matches single-action controllers.
     *
     * @param string $method Method name on the controller class (e.g. `'show'`).
     * @return self
     */
    public function controllerMethod(string $method): self
    {
        $this->operation['x-controller-method'] = $method;

        return $this;
    }

    /**
     * Set the Laravel route name used to resolve the endpoint's HTTP method and path.
     *
     * Stored as the vendor extension `x-route-name`. When present, the Laravel generator
     * looks up the named route and uses its URI and HTTP method instead of the values
     * set via `method()` and `path()`.
     *
     * @param string $routeName Named route identifier (e.g. `'customers.show'`).
     * @return self
     */
    public function routeName(string $routeName): self
    {
        $this->operation['x-route-name'] = $routeName;

        return $this;
    }

    /**
     * Set the fully-qualified FormRequest class that the controller method expects.
     *
     * Stored as the vendor extension `x-request-handler`. The Laravel generator uses
     * this to verify via reflection that the controller method actually type-hints the
     * declared FormRequest class, catching drift between the spec and the implementation.
     *
     * @param string $requestHandler Fully-qualified FormRequest class name.
     * @return self
     */
    public function requestHandler(string $requestHandler): self
    {
        $this->operation['x-request-handler'] = $requestHandler;

        return $this;
    }

    /**
     * Set the unique operation identifier for this endpoint.
     *
     * Must be unique across all endpoints in the document. The generator throws
     * {@see \Cline\OpenApi\Exceptions\DuplicateOperationIdException} if duplicates are found.
     *
     * @param string $operationId Unique string identifier for the operation.
     * @return self
     */
    public function operationId(string $operationId): self
    {
        $this->operation['operationId'] = $operationId;

        return $this;
    }

    /**
     * Set the HTTP method for this endpoint.
     *
     * The value is normalized to lowercase. When a `routeName` or `controller` binding
     * is used, the Laravel generator overrides this with the actual route method.
     *
     * @param string $method HTTP method string (e.g. `'GET'`, `'post'`).
     * @return self
     */
    public function method(string $method): self
    {
        $this->method = mb_strtolower($method);

        return $this;
    }

    /**
     * Set the URL path template for this endpoint.
     *
     * When a route binding is present, the Laravel generator overrides this value
     * with the path derived from the matched route.
     *
     * @param string $path URL path template with optional `{parameter}` placeholders (e.g. `'/customers/{id}'`).
     * @return self
     */
    public function path(string $path): self
    {
        $this->path = $path;

        return $this;
    }

    /**
     * Set a short summary of the endpoint's purpose.
     *
     * @param string $summary Brief, one-line description of the operation.
     * @return self
     */
    public function summary(string $summary): self
    {
        $this->operation['summary'] = $summary;

        return $this;
    }

    /**
     * Set a longer description of the endpoint's behavior, accepting CommonMark.
     *
     * @param string $description Detailed description of the operation.
     * @return self
     */
    public function description(string $description): self
    {
        $this->operation['description'] = $description;

        return $this;
    }

    /**
     * Mark this endpoint as deprecated.
     *
     * @param bool $deprecated Pass `false` to explicitly un-mark as deprecated.
     * @return self
     */
    public function deprecated(bool $deprecated = true): self
    {
        $this->operation['deprecated'] = $deprecated;

        return $this;
    }

    /**
     * Attach external documentation to this endpoint.
     *
     * @param ExternalDocsBuilder $externalDocs Configured external documentation builder.
     * @return self
     */
    public function externalDocs(ExternalDocsBuilder $externalDocs): self
    {
        $this->operation['externalDocs'] = $externalDocs->toArray();

        return $this;
    }

    /**
     * Add a tag to categorize this endpoint in the generated documentation.
     *
     * @param string $tag Tag name (e.g. `'Customers'`).
     * @return self
     */
    public function tag(string $tag): self
    {
        $tags = $this->operation['tags'] ?? [];

        if (!is_array($tags)) {
            $tags = [];
        }

        $tags[] = $tag;
        $this->operation['tags'] = $tags;

        return $this;
    }

    /**
     * Add a query string parameter using a shorthand schema-based signature.
     *
     * The `description` field is extracted from the schema and moved to the
     * parameter level before the schema is stored.
     *
     * @param string        $name     Parameter name as it appears in the query string.
     * @param SchemaBuilder $schema   Schema defining the parameter's type and constraints.
     * @param bool          $required Whether the parameter is required.
     * @return self
     */
    public function queryParameter(string $name, SchemaBuilder $schema, bool $required = false): self
    {
        return $this->parameter($name, ParameterLocation::Query, $schema, $required);
    }

    /**
     * Add a parameter inline using a schema-based shorthand.
     *
     * The `description` field is lifted from the schema and stored at the parameter
     * level to comply with the OpenAPI specification structure. Path parameters are
     * always required regardless of the `$required` argument.
     *
     * @param string            $name     Parameter name.
     * @param ParameterLocation $location Where the parameter appears in the request.
     * @param SchemaBuilder     $schema   Schema defining the parameter's type and constraints.
     * @param bool              $required Whether the parameter is required.
     * @return self
     */
    public function parameter(
        string $name,
        ParameterLocation $location,
        SchemaBuilder $schema,
        bool $required = false,
    ): self {
        $parameters = $this->operation['parameters'] ?? [];

        if (!is_array($parameters)) {
            $parameters = [];
        }

        $parameterSchema = $schema->toArray();
        $parameterDescription = $parameterSchema['description'] ?? null;
        unset($parameterSchema['description']);

        $parameters[] = [
            'name' => $name,
            'in' => $location->value,
            'description' => is_string($parameterDescription) ? $parameterDescription : null,
            'required' => $required,
            'schema' => $parameterSchema,
        ];
        $this->operation['parameters'] = $parameters;

        return $this;
    }

    /**
     * Add a fully configured parameter object.
     *
     * @param ParameterBuilder $parameter Configured parameter builder.
     * @return self
     */
    public function parameterObject(ParameterBuilder $parameter): self
    {
        $parameters = $this->operation['parameters'] ?? [];

        if (!is_array($parameters)) {
            $parameters = [];
        }

        $parameters[] = $parameter->toArray();
        $this->operation['parameters'] = $parameters;

        return $this;
    }

    /**
     * Add a `$ref` parameter pointer to a named component under `components.parameters`.
     *
     * @param string $name Component name as registered in the OpenAPI document.
     * @return self
     */
    public function parameterReference(string $name): self
    {
        $parameters = $this->operation['parameters'] ?? [];

        if (!is_array($parameters)) {
            $parameters = [];
        }

        $parameters[] = ['$ref' => sprintf('#/components/parameters/%s', $name)];
        $this->operation['parameters'] = $parameters;

        return $this;
    }

    /**
     * Add a response definition for a given HTTP status code.
     *
     * Any schema components generated inside the response builder are collected
     * and surfaced via `generatedComponents()`.
     *
     * @param string          $status   HTTP status code string (e.g. `'200'`, `'404'`, `'default'`).
     * @param ResponseBuilder $response Configured response builder.
     * @return self
     */
    public function response(string $status, ResponseBuilder $response): self
    {
        $responses = $this->operation['responses'] ?? [];

        if (!is_array($responses)) {
            $responses = [];
        }

        $responses[$status] = $response->toArray();
        $this->operation['responses'] = $responses;
        $this->components = $this->components->merge($response->generatedComponents());

        return $this;
    }

    /**
     * Add a `$ref` response pointer to a named component under `components.responses`.
     *
     * @param string $status HTTP status code string (e.g. `'404'`).
     * @param string $name   Component name as registered in the OpenAPI document.
     * @return self
     */
    public function responseReference(string $status, string $name): self
    {
        $responses = $this->operation['responses'] ?? [];

        if (!is_array($responses)) {
            $responses = [];
        }

        $responses[$status] = ['$ref' => sprintf('#/components/responses/%s', $name)];
        $this->operation['responses'] = $responses;

        return $this;
    }

    /**
     * Set the request body definition for this endpoint.
     *
     * @param RequestBodyBuilder $requestBody Configured request body builder.
     * @return self
     */
    public function requestBody(RequestBodyBuilder $requestBody): self
    {
        $this->operation['requestBody'] = $requestBody->toArray();

        return $this;
    }

    /**
     * Set the request body as a `$ref` pointer to a named component under `components.requestBodies`.
     *
     * @param string $name Component name as registered in the OpenAPI document.
     * @return self
     */
    public function requestBodyReference(string $name): self
    {
        $this->operation['requestBody'] = ['$ref' => sprintf('#/components/requestBodies/%s', $name)];

        return $this;
    }

    /**
     * Add a callback definition to this endpoint.
     *
     * @param string          $name     The callback name key in the operation's `callbacks` map.
     * @param CallbackBuilder $callback Configured callback builder.
     * @return self
     */
    public function callback(string $name, CallbackBuilder $callback): self
    {
        $callbacks = $this->operation['callbacks'] ?? [];

        if (!is_array($callbacks)) {
            $callbacks = [];
        }

        $callbacks[$name] = $callback->toArray();
        $this->operation['callbacks'] = $callbacks;

        return $this;
    }

    /**
     * Override the document-level security requirements for this specific endpoint.
     *
     * Pass an empty array to make this endpoint publicly accessible even when
     * the document declares a global security requirement.
     *
     * @param list<array<string, list<string>>> $security Security requirement objects for this operation.
     * @return self
     */
    public function security(array $security): self
    {
        $this->operation['security'] = $security;

        return $this;
    }

    /**
     * Deep-merge a raw array fragment into the operation definition.
     *
     * Useful for adding fields not covered by the typed methods. Existing keys
     * are overwritten recursively.
     *
     * @param array<string, mixed> $fragment Raw key-value pairs to merge.
     * @return self
     */
    public function merge(array $fragment): self
    {
        /** @var array<string, mixed> $merged */
        $merged = array_replace_recursive($this->operation, $fragment);
        $this->operation = $merged;

        return $this;
    }

    /**
     * Set an arbitrary vendor extension or additional field on the operation object.
     *
     * @param string $key   Field key, conventionally prefixed with `x-` for extensions.
     * @param mixed  $value Field value.
     * @return self
     */
    public function extension(string $key, mixed $value): self
    {
        $this->operation[$key] = $value;

        return $this;
    }

    /**
     * Return the HTTP method for this endpoint in lowercase.
     *
     * @return string
     */
    public function methodName(): string
    {
        return $this->method;
    }

    /**
     * Return the URL path template for this endpoint.
     *
     * @return string
     */
    public function routePath(): string
    {
        return $this->path;
    }

    /**
     * Serialize the operation definition, including vendor extension fields.
     *
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return $this->operation;
    }

    /**
     * Return schema components generated inline by response builders on this endpoint.
     *
     * @return GeneratedComponents
     */
    public function generatedComponents(): GeneratedComponents
    {
        return $this->components;
    }
}
