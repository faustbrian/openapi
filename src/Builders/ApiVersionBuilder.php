<?php declare(strict_types=1);

namespace Cline\OpenApi\Builders;

use Cline\OpenApi\Contracts\EndpointSpecificationInterface;
use Cline\OpenApi\Contracts\ResourceSchemaSpecificationInterface;
use Cline\OpenApi\Contracts\SchemaSpecificationInterface;

use function array_replace_recursive;
use function is_array;

/**
 * Fluent builder for the top-level OpenAPI version document.
 *
 * Collects all configuration for a single API version — info metadata, servers, security schemes, reusable
 * components, endpoint specifications, and schema specifications — and exposes them to the {@see
 * \Cline\OpenApi\Generator} for assembly into a complete OpenAPI 3.1 document.
 *
 * Intended to be used inside an {@see \Cline\OpenApi\Contracts\ApiVersionSpecificationInterface} implementation, where
 * the `describe` method receives a fresh instance of this builder and returns it after configuration.
 *
 * ```php public function describe(ApiVersionBuilder $version): ApiVersionBuilder {
 *     return $version
 *         ->title('Customers API')
 *         ->version('1.0.0')
 *         ->server('https://api.example.com')
 *         ->endpoint(ListCustomersEndpoint::class)
 *         ->securityScheme('bearerAuth', OpenApi::securityScheme(SecuritySchemeType::Http)->scheme('bearer'));
 * } ```
 */
final class ApiVersionBuilder
{
    /**
     * Accumulated `info` object fields set via shorthand or `infoObject()`.
     *
     * @var array<string, mixed>
     */
    private array $info = [];

    /**
     * List of server objects to include in the document's `servers` array.
     *
     * @var list<array<string, mixed>>
     */
    private array $servers = [];

    /**
     * Named header definitions to register under `components.headers`.
     *
     * @var array<string, array<string, mixed>>
     */
    private array $headers = [];

    /**
     * Named security scheme definitions to register under `components.securitySchemes`.
     *
     * @var array<string, array<string, mixed>>
     */
    private array $securitySchemes = [];

    /**
     * Global security requirements applied to all operations that do not declare their own `security` field.
     *
     * @var list<array<string, list<string>>>
     */
    private array $security = [];

    /**
     * Schema specifications to resolve and register under `components.schemas`.
     *
     * @var list<class-string<SchemaSpecificationInterface>|SchemaSpecificationInterface>
     */
    private array $schemas = [];

    /**
     * Reusable API resource/model schema specifications to resolve and register under `components.schemas`.
     *
     * @var list<class-string<ResourceSchemaSpecificationInterface>|ResourceSchemaSpecificationInterface>
     */
    private array $resources = [];

    /**
     * Endpoint specifications to resolve and include as path operations.
     *
     * @var list<class-string<EndpointSpecificationInterface>|EndpointSpecificationInterface>
     */
    private array $endpoints = [];

    /**
     * Reusable component definitions to merge under `components`, keyed by component type (e.g. `'schemas'`,
     * `'responses'`, `'parameters'`).
     *
     * @var array<string, array<string, mixed>>
     */
    private array $components = [];

    /**
     * Extra top-level fields merged directly into the document (e.g. `tags`, `externalDocs`, `webhooks`).
     *
     * @var array<string, mixed>
     */
    private array $extra = [];

    /**
     * Set the API title in the `info` object.
     *
     * @param string $title Human-readable name of the API.
     */
    public function title(string $title): self
    {
        $this->info['title'] = $title;

        return $this;
    }

    /**
     * Set the full `info` object from an {@see InfoBuilder} instance, replacing any fields previously set via shorthand
     * methods such as `title()` or `version()`.
     *
     * @param InfoBuilder $info Fully configured info builder.
     */
    public function infoObject(InfoBuilder $info): self
    {
        $this->info = $info->toArray();

        return $this;
    }

    /**
     * Set the API version string in the `info` object.
     *
     * @param string $version SemVer or date-based version string (e.g. `'1.0.0'`).
     */
    public function version(string $version): self
    {
        $this->info['version'] = $version;

        return $this;
    }

    /**
     * Set the API description in the `info` object.
     *
     * @param string $description CommonMark-compatible description of the API.
     */
    public function description(string $description): self
    {
        $this->info['description'] = $description;

        return $this;
    }

    /**
     * Add a server to the document's `servers` array using a URL and optional description.
     *
     * @param string $url         Absolute or relative URL of the server.
     * @param string $description Optional human-readable label for the server. Omitted from
     *                            the output when empty.
     */
    public function server(string $url, string $description = ''): self
    {
        $server = ['url' => $url];

        if ($description !== '') {
            $server['description'] = $description;
        }

        $this->servers[] = $server;

        return $this;
    }

    /**
     * Add a fully configured server object to the document's `servers` array.
     *
     * @param ServerBuilder $server Configured server builder.
     */
    public function serverObject(ServerBuilder $server): self
    {
        $this->servers[] = $server->toArray();

        return $this;
    }

    /**
     * Register a reusable header definition under `components.headers`.
     *
     * @param string        $name   The key used to reference this header within the components object.
     * @param HeaderBuilder $header Configured header builder.
     */
    public function header(string $name, HeaderBuilder $header): self
    {
        $this->headers[$name] = $header->toArray();

        return $this;
    }

    /**
     * Register a security scheme under `components.securitySchemes`.
     *
     * @param string                $name           The key used to reference this scheme in security requirement objects.
     * @param SecuritySchemeBuilder $securityScheme Configured security scheme builder.
     */
    public function securityScheme(string $name, SecuritySchemeBuilder $securityScheme): self
    {
        $this->securitySchemes[$name] = $securityScheme->toArray();

        return $this;
    }

    /**
     * Add a global security requirement by name and optional OAuth scopes.
     *
     * Operations that do not override `security` will inherit this requirement.
     *
     * @param string       $name   The name of a security scheme registered via `securityScheme()`.
     * @param list<string> $scopes Required OAuth scopes; use an empty array for non-OAuth schemes.
     */
    public function securityRequirement(string $name, array $scopes = []): self
    {
        $this->security[] = [$name => $scopes];

        return $this;
    }

    /**
     * Add a global security requirement from a {@see SecurityRequirementBuilder} instance.
     *
     * @param SecurityRequirementBuilder $securityRequirement Configured security requirement builder.
     */
    public function securityRequirementObject(SecurityRequirementBuilder $securityRequirement): self
    {
        $this->security[] = $securityRequirement->toArray();

        return $this;
    }

    /**
     * Register a schema specification to be resolved and added to `components.schemas`.
     *
     * Accepts either a class name (instantiated lazily during generation) or an already-constructed instance.
     *
     * @param class-string<SchemaSpecificationInterface>|SchemaSpecificationInterface $schema
     */
    public function schema(string|SchemaSpecificationInterface $schema): self
    {
        $this->schemas[] = $schema;

        return $this;
    }

    /**
     * Register a reusable API resource/model schema specification.
     *
     * Resource schema specifications can emit the primary resource schema and additional related components, such as
     * collection schemas or JSON:API document wrappers.
     *
     * @param class-string<ResourceSchemaSpecificationInterface>|ResourceSchemaSpecificationInterface $resource
     */
    public function resource(string|ResourceSchemaSpecificationInterface $resource): self
    {
        $this->resources[] = $resource;

        return $this;
    }

    /**
     * Register an endpoint specification to be resolved and included as a path operation.
     *
     * Accepts either a class name (instantiated lazily during generation) or an already-constructed instance.
     *
     * @param class-string<EndpointSpecificationInterface>|EndpointSpecificationInterface $endpoint
     */
    public function endpoint(string|EndpointSpecificationInterface $endpoint): self
    {
        $this->endpoints[] = $endpoint;

        return $this;
    }

    /**
     * Set the top-level `externalDocs` field.
     *
     * @param ExternalDocsBuilder $externalDocs Configured external documentation builder.
     */
    public function externalDocs(ExternalDocsBuilder $externalDocs): self
    {
        $this->extra['externalDocs'] = $externalDocs->toArray();

        return $this;
    }

    /**
     * Append a tag definition to the top-level `tags` array.
     *
     * @param TagBuilder $tag Configured tag builder.
     */
    public function tag(TagBuilder $tag): self
    {
        $tags = $this->extra['tags'] ?? [];

        if (!is_array($tags)) {
            $tags = [];
        }

        $tags[] = $tag->toArray();
        $this->extra['tags'] = $tags;

        return $this;
    }

    /**
     * Add a webhook as a single-operation path item under the `webhooks` map.
     *
     * This is a shorthand that wraps the operation in a new {@see PathItemBuilder}. Use `webhookPathItem()` when you
     * need to attach multiple methods or shared parameters to the same webhook path.
     *
     * @param string           $name      The webhook name key in the `webhooks` map.
     * @param string           $method    HTTP method string (e.g. `'post'`).
     * @param OperationBuilder $operation Configured operation builder.
     */
    public function webhook(string $name, string $method, OperationBuilder $operation): self
    {
        return $this->webhookPathItem(
            $name,
            new PathItemBuilder()->operation($method, $operation),
        );
    }

    /**
     * Add a fully configured path item to the `webhooks` map.
     *
     * @param string          $name     The webhook name key in the `webhooks` map.
     * @param PathItemBuilder $pathItem Configured path item builder.
     */
    public function webhookPathItem(string $name, PathItemBuilder $pathItem): self
    {
        $webhooks = $this->extra['webhooks'] ?? [];

        if (!is_array($webhooks)) {
            $webhooks = [];
        }

        $webhooks[$name] = $pathItem->toArray();
        $this->extra['webhooks'] = $webhooks;

        return $this;
    }

    /**
     * Register a reusable schema definition under `components.schemas`.
     *
     * @param string        $name   The component name used in `$ref` pointers.
     * @param SchemaBuilder $schema Configured schema builder.
     */
    public function schemaComponent(string $name, SchemaBuilder $schema): self
    {
        return $this->component('schemas', $name, $schema->toArray());
    }

    /**
     * Register a reusable request body definition under `components.requestBodies`.
     *
     * @param string             $name        The component name used in `$ref` pointers.
     * @param RequestBodyBuilder $requestBody Configured request body builder.
     */
    public function requestBodyComponent(string $name, RequestBodyBuilder $requestBody): self
    {
        return $this->component('requestBodies', $name, $requestBody->toArray());
    }

    /**
     * Register a reusable example definition under `components.examples`.
     *
     * @param string         $name    The component name used in `$ref` pointers.
     * @param ExampleBuilder $example Configured example builder.
     */
    public function exampleComponent(string $name, ExampleBuilder $example): self
    {
        return $this->component('examples', $name, $example->toArray());
    }

    /**
     * Register a reusable link definition under `components.links`.
     *
     * @param string      $name The component name used in `$ref` pointers.
     * @param LinkBuilder $link Configured link builder.
     */
    public function linkComponent(string $name, LinkBuilder $link): self
    {
        return $this->component('links', $name, $link->toArray());
    }

    /**
     * Register a reusable response definition under `components.responses`.
     *
     * @param string          $name     The component name used in `$ref` pointers.
     * @param ResponseBuilder $response Configured response builder.
     */
    public function responseComponent(string $name, ResponseBuilder $response): self
    {
        return $this->component('responses', $name, $response->toArray());
    }

    /**
     * Register a reusable parameter definition under `components.parameters`.
     *
     * @param string           $name      The component name used in `$ref` pointers.
     * @param ParameterBuilder $parameter Configured parameter builder.
     */
    public function parameterComponent(string $name, ParameterBuilder $parameter): self
    {
        return $this->component('parameters', $name, $parameter->toArray());
    }

    /**
     * Register a reusable callback definition under `components.callbacks`.
     *
     * @param string          $name     The component name used in `$ref` pointers.
     * @param CallbackBuilder $callback Configured callback builder.
     */
    public function callbackComponent(string $name, CallbackBuilder $callback): self
    {
        return $this->component('callbacks', $name, $callback->toArray());
    }

    /**
     * Register an arbitrary reusable definition under a named component type.
     *
     * This is the underlying method used by all typed component helpers. Use it directly when you need to add a
     * component type not covered by the named methods (e.g. `'pathItems'`).
     *
     * @param string               $type       The component sub-object key (e.g. `'schemas'`, `'responses'`).
     * @param string               $name       The component name used in `$ref` pointers.
     * @param array<string, mixed> $definition The serialized component definition.
     */
    public function component(string $type, string $name, array $definition): self
    {
        $definitions = $this->components[$type] ?? [];
        $definitions[$name] = $definition;
        $this->components[$type] = $definitions;

        return $this;
    }

    /**
     * Deep-merge a raw array fragment into the extra top-level fields.
     *
     * Useful for adding vendor extensions or spec fields not covered by the typed builder methods. Existing keys are
     * overwritten recursively.
     *
     * @param array<string, mixed> $fragment Raw key-value pairs to merge.
     */
    public function merge(array $fragment): self
    {
        /** @var array<string, mixed> $merged */
        $merged = array_replace_recursive($this->extra, $fragment);
        $this->extra = $merged;

        return $this;
    }

    /**
     * Return the accumulated `info` object fields.
     *
     * @return array<string, mixed>
     */
    public function info(): array
    {
        return $this->info;
    }

    /**
     * Return the list of server objects.
     *
     * @return list<array<string, mixed>>
     */
    public function servers(): array
    {
        return $this->servers;
    }

    /**
     * Return the named header component definitions.
     *
     * @return array<string, array<string, mixed>>
     */
    public function headers(): array
    {
        return $this->headers;
    }

    /**
     * Return the named security scheme component definitions.
     *
     * @return array<string, array<string, mixed>>
     */
    public function securitySchemes(): array
    {
        return $this->securitySchemes;
    }

    /**
     * Return the global security requirements.
     *
     * @return list<array<string, list<string>>>
     */
    public function security(): array
    {
        return $this->security;
    }

    /**
     * Return the registered schema specifications.
     *
     * @return list<class-string<SchemaSpecificationInterface>|SchemaSpecificationInterface>
     */
    public function schemas(): array
    {
        return $this->schemas;
    }

    /**
     * Return the registered resource schema specifications.
     *
     * @return list<class-string<ResourceSchemaSpecificationInterface>|ResourceSchemaSpecificationInterface>
     */
    public function resources(): array
    {
        return $this->resources;
    }

    /**
     * Return the registered endpoint specifications.
     *
     * @return list<class-string<EndpointSpecificationInterface>|EndpointSpecificationInterface>
     */
    public function endpoints(): array
    {
        return $this->endpoints;
    }

    /**
     * Return all explicitly registered component definitions, keyed by component type.
     *
     * @return array<string, array<string, mixed>>
     */
    public function components(): array
    {
        return $this->components;
    }

    /**
     * Return extra top-level fields to merge into the document (e.g. `tags`, `webhooks`).
     *
     * @return array<string, mixed>
     */
    public function extra(): array
    {
        return $this->extra;
    }
}
