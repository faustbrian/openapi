<?php declare(strict_types=1);

namespace Cline\OpenApi\Builders;

use Cline\OpenApi\Enums\ParameterLocation;
use Cline\OpenApi\Support\GeneratedComponents;

use function array_replace_recursive;
use function is_array;
use function is_string;
use function mb_strtolower;
use function sprintf;

final class EndpointBuilder
{
    /** @var array<string, mixed> */
    private array $operation = [];

    private string $method = 'get';

    private string $path = '/';

    private GeneratedComponents $components;

    public function __construct()
    {
        $this->components = new GeneratedComponents();
    }

    public function controller(string $controller): self
    {
        $this->operation['x-controller'] = $controller;

        return $this;
    }

    public function controllerMethod(string $method): self
    {
        $this->operation['x-controller-method'] = $method;

        return $this;
    }

    public function routeName(string $routeName): self
    {
        $this->operation['x-route-name'] = $routeName;

        return $this;
    }

    public function requestHandler(string $requestHandler): self
    {
        $this->operation['x-request-handler'] = $requestHandler;

        return $this;
    }

    public function operationId(string $operationId): self
    {
        $this->operation['operationId'] = $operationId;

        return $this;
    }

    public function method(string $method): self
    {
        $this->method = mb_strtolower($method);

        return $this;
    }

    public function path(string $path): self
    {
        $this->path = $path;

        return $this;
    }

    public function summary(string $summary): self
    {
        $this->operation['summary'] = $summary;

        return $this;
    }

    public function description(string $description): self
    {
        $this->operation['description'] = $description;

        return $this;
    }

    public function deprecated(bool $deprecated = true): self
    {
        $this->operation['deprecated'] = $deprecated;

        return $this;
    }

    public function externalDocs(ExternalDocsBuilder $externalDocs): self
    {
        $this->operation['externalDocs'] = $externalDocs->toArray();

        return $this;
    }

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

    public function queryParameter(string $name, SchemaBuilder $schema, bool $required = false): self
    {
        return $this->parameter($name, ParameterLocation::Query, $schema, $required);
    }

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

    public function requestBody(RequestBodyBuilder $requestBody): self
    {
        $this->operation['requestBody'] = $requestBody->toArray();

        return $this;
    }

    public function requestBodyReference(string $name): self
    {
        $this->operation['requestBody'] = ['$ref' => sprintf('#/components/requestBodies/%s', $name)];

        return $this;
    }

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
     * @param list<array<string, list<string>>> $security
     */
    public function security(array $security): self
    {
        $this->operation['security'] = $security;

        return $this;
    }

    /**
     * @param array<string, mixed> $fragment
     */
    public function merge(array $fragment): self
    {
        /** @var array<string, mixed> $merged */
        $merged = array_replace_recursive($this->operation, $fragment);
        $this->operation = $merged;

        return $this;
    }

    public function extension(string $key, mixed $value): self
    {
        $this->operation[$key] = $value;

        return $this;
    }

    public function methodName(): string
    {
        return $this->method;
    }

    public function routePath(): string
    {
        return $this->path;
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return $this->operation;
    }

    public function generatedComponents(): GeneratedComponents
    {
        return $this->components;
    }
}
