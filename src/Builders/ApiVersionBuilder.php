<?php declare(strict_types=1);

namespace Cline\OpenApi\Builders;

use Cline\OpenApi\Contracts\EndpointSpecificationInterface;
use Cline\OpenApi\Contracts\SchemaSpecificationInterface;

use function array_replace_recursive;
use function is_array;

final class ApiVersionBuilder
{
    /** @var array<string, mixed> */
    private array $info = [];

    /** @var list<array<string, mixed>> */
    private array $servers = [];

    /** @var array<string, array<string, mixed>> */
    private array $headers = [];

    /** @var array<string, array<string, mixed>> */
    private array $securitySchemes = [];

    /** @var list<array<string, list<string>>> */
    private array $security = [];

    /** @var list<class-string<SchemaSpecificationInterface>|SchemaSpecificationInterface> */
    private array $schemas = [];

    /** @var list<class-string<EndpointSpecificationInterface>|EndpointSpecificationInterface> */
    private array $endpoints = [];

    /** @var array<string, array<string, mixed>> */
    private array $components = [];

    /** @var array<string, mixed> */
    private array $extra = [];

    public function title(string $title): self
    {
        $this->info['title'] = $title;

        return $this;
    }

    public function infoObject(InfoBuilder $info): self
    {
        $this->info = $info->toArray();

        return $this;
    }

    public function version(string $version): self
    {
        $this->info['version'] = $version;

        return $this;
    }

    public function description(string $description): self
    {
        $this->info['description'] = $description;

        return $this;
    }

    public function server(string $url, string $description = ''): self
    {
        $server = ['url' => $url];

        if ($description !== '') {
            $server['description'] = $description;
        }

        $this->servers[] = $server;

        return $this;
    }

    public function serverObject(ServerBuilder $server): self
    {
        $this->servers[] = $server->toArray();

        return $this;
    }

    public function header(string $name, HeaderBuilder $header): self
    {
        $this->headers[$name] = $header->toArray();

        return $this;
    }

    public function securityScheme(string $name, SecuritySchemeBuilder $securityScheme): self
    {
        $this->securitySchemes[$name] = $securityScheme->toArray();

        return $this;
    }

    /**
     * @param list<string> $scopes
     */
    public function securityRequirement(string $name, array $scopes = []): self
    {
        $this->security[] = [$name => $scopes];

        return $this;
    }

    public function securityRequirementObject(SecurityRequirementBuilder $securityRequirement): self
    {
        $this->security[] = $securityRequirement->toArray();

        return $this;
    }

    /**
     * @param class-string<SchemaSpecificationInterface>|SchemaSpecificationInterface $schema
     */
    public function schema(string|SchemaSpecificationInterface $schema): self
    {
        $this->schemas[] = $schema;

        return $this;
    }

    /**
     * @param class-string<EndpointSpecificationInterface>|EndpointSpecificationInterface $endpoint
     */
    public function endpoint(string|EndpointSpecificationInterface $endpoint): self
    {
        $this->endpoints[] = $endpoint;

        return $this;
    }

    public function externalDocs(ExternalDocsBuilder $externalDocs): self
    {
        $this->extra['externalDocs'] = $externalDocs->toArray();

        return $this;
    }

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

    public function webhook(string $name, string $method, OperationBuilder $operation): self
    {
        return $this->webhookPathItem(
            $name,
            new PathItemBuilder()->operation($method, $operation),
        );
    }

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

    public function schemaComponent(string $name, SchemaBuilder $schema): self
    {
        return $this->component('schemas', $name, $schema->toArray());
    }

    public function requestBodyComponent(string $name, RequestBodyBuilder $requestBody): self
    {
        return $this->component('requestBodies', $name, $requestBody->toArray());
    }

    public function exampleComponent(string $name, ExampleBuilder $example): self
    {
        return $this->component('examples', $name, $example->toArray());
    }

    public function linkComponent(string $name, LinkBuilder $link): self
    {
        return $this->component('links', $name, $link->toArray());
    }

    public function responseComponent(string $name, ResponseBuilder $response): self
    {
        return $this->component('responses', $name, $response->toArray());
    }

    public function parameterComponent(string $name, ParameterBuilder $parameter): self
    {
        return $this->component('parameters', $name, $parameter->toArray());
    }

    public function callbackComponent(string $name, CallbackBuilder $callback): self
    {
        return $this->component('callbacks', $name, $callback->toArray());
    }

    /**
     * @param array<string, mixed> $definition
     */
    public function component(string $type, string $name, array $definition): self
    {
        $definitions = $this->components[$type] ?? [];
        $definitions[$name] = $definition;
        $this->components[$type] = $definitions;

        return $this;
    }

    /**
     * @param array<string, mixed> $fragment
     */
    public function merge(array $fragment): self
    {
        /** @var array<string, mixed> $merged */
        $merged = array_replace_recursive($this->extra, $fragment);
        $this->extra = $merged;

        return $this;
    }

    /**
     * @return array<string, mixed>
     */
    public function info(): array
    {
        return $this->info;
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function servers(): array
    {
        return $this->servers;
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    public function headers(): array
    {
        return $this->headers;
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    public function securitySchemes(): array
    {
        return $this->securitySchemes;
    }

    /**
     * @return list<array<string, list<string>>>
     */
    public function security(): array
    {
        return $this->security;
    }

    /**
     * @return list<class-string<SchemaSpecificationInterface>|SchemaSpecificationInterface>
     */
    public function schemas(): array
    {
        return $this->schemas;
    }

    /**
     * @return list<class-string<EndpointSpecificationInterface>|EndpointSpecificationInterface>
     */
    public function endpoints(): array
    {
        return $this->endpoints;
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    public function components(): array
    {
        return $this->components;
    }

    /**
     * @return array<string, mixed>
     */
    public function extra(): array
    {
        return $this->extra;
    }
}
