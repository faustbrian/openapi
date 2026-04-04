<?php declare(strict_types=1);

namespace Cline\OpenApi\Builders;

use function array_replace_recursive;
use function is_array;
use function sprintf;

final class OperationBuilder
{
    /** @var array<string, mixed> */
    private array $operation = [];

    public function operationId(string $operationId): self
    {
        $this->operation['operationId'] = $operationId;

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

    public function response(string $status, ResponseBuilder $response): self
    {
        $responses = $this->operation['responses'] ?? [];

        if (!is_array($responses)) {
            $responses = [];
        }

        $responses[$status] = $response->toArray();
        $this->operation['responses'] = $responses;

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

    public function extension(string $key, mixed $value): self
    {
        $this->operation[$key] = $value;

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

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return $this->operation;
    }
}
