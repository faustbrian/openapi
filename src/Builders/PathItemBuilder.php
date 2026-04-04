<?php declare(strict_types=1);

namespace Cline\OpenApi\Builders;

use function is_array;
use function mb_strtolower;
use function sprintf;

/**
 * Fluent builder for an OpenAPI Path Item Object.
 *
 * Describes the operations available on a single URL path. Each HTTP method
 * is attached via {@see operation()}, and shared path-level parameters may be
 * declared to apply to all operations on the path.
 *
 * ```php
 * $pathItem = OpenApi::pathItem()
 *     ->operation('get', OpenApi::operation()->operationId('listCustomers')->response('200', $response))
 *     ->operation('post', OpenApi::operation()->operationId('createCustomer')->requestBody($body));
 * ```
 *
 * @see https://spec.openapis.org/oas/v3.1.0#path-item-object
 */
final class PathItemBuilder
{
    /**
     * Accumulated path item definition fields.
     *
     * @var array<string, mixed>
     */
    private array $pathItem = [];

    /**
     * Set a `$ref` to another path item definition to inherit its fields.
     *
     * @param string $reference URI reference pointing to the external path item to include.
     * @return self
     */
    public function reference(string $reference): self
    {
        $this->pathItem['$ref'] = $reference;

        return $this;
    }

    /**
     * Set a short summary that applies to all operations on this path.
     *
     * @param string $summary One-line description of the path's purpose.
     * @return self
     */
    public function summary(string $summary): self
    {
        $this->pathItem['summary'] = $summary;

        return $this;
    }

    /**
     * Set a description that applies to all operations on this path, accepting CommonMark.
     *
     * @param string $description Detailed description of the path.
     * @return self
     */
    public function description(string $description): self
    {
        $this->pathItem['description'] = $description;

        return $this;
    }

    /**
     * Attach an operation to a specific HTTP method on this path.
     *
     * The method is normalized to lowercase before being stored. Each call
     * overwrites any previously set operation for the same method.
     *
     * @param string           $method    HTTP method (e.g. `'get'`, `'POST'`, `'delete'`).
     * @param OperationBuilder $operation Configured operation builder.
     * @return self
     */
    public function operation(string $method, OperationBuilder $operation): self
    {
        $this->pathItem[mb_strtolower($method)] = $operation->toArray();

        return $this;
    }

    /**
     * Add a shared inline parameter that applies to all operations on this path.
     *
     * Operation-level parameters with the same name and location override path-level ones.
     *
     * @param ParameterBuilder $parameter Configured parameter builder.
     * @return self
     */
    public function parameterObject(ParameterBuilder $parameter): self
    {
        $parameters = $this->pathItem['parameters'] ?? [];

        if (!is_array($parameters)) {
            $parameters = [];
        }

        $parameters[] = $parameter->toArray();
        $this->pathItem['parameters'] = $parameters;

        return $this;
    }

    /**
     * Add a `$ref` pointer to a reusable path-level parameter under `components.parameters`.
     *
     * @param string $name Component name as registered under `components.parameters`.
     * @return self
     */
    public function parameterReference(string $name): self
    {
        $parameters = $this->pathItem['parameters'] ?? [];

        if (!is_array($parameters)) {
            $parameters = [];
        }

        $parameters[] = ['$ref' => sprintf('#/components/parameters/%s', $name)];
        $this->pathItem['parameters'] = $parameters;

        return $this;
    }

    /**
     * Add a server that overrides the document-level servers for operations on this path.
     *
     * @param ServerBuilder $server Configured server builder.
     * @return self
     */
    public function serverObject(ServerBuilder $server): self
    {
        $servers = $this->pathItem['servers'] ?? [];

        if (!is_array($servers)) {
            $servers = [];
        }

        $servers[] = $server->toArray();
        $this->pathItem['servers'] = $servers;

        return $this;
    }

    /**
     * Serialize the path item object to the array structure expected by the OpenAPI specification.
     *
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return $this->pathItem;
    }
}
