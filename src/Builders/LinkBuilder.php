<?php declare(strict_types=1);

namespace Cline\OpenApi\Builders;

use function is_array;

/**
 * Fluent builder for an OpenAPI Link Object.
 *
 * Describes a possible design-time link between responses and other operations.
 * Links enable documenting how the output of one operation can be used as the
 * input to another, providing a degree of navigability between related operations.
 *
 * @see https://spec.openapis.org/oas/v3.1.0#link-object
 */
final class LinkBuilder
{
    /**
     * Accumulated link definition fields.
     *
     * @var array<string, mixed>
     */
    private array $link = [];

    /**
     * Identify the target operation by its `operationId`.
     *
     * Mutually exclusive with `operationRef()`.
     *
     * @param string $operationId The `operationId` of the target operation.
     * @return self
     */
    public function operationId(string $operationId): self
    {
        $this->link['operationId'] = $operationId;

        return $this;
    }

    /**
     * Identify the target operation by a relative or absolute URI reference.
     *
     * Mutually exclusive with `operationId()`.
     *
     * @param string $operationRef URI reference to the target operation.
     * @return self
     */
    public function operationRef(string $operationRef): self
    {
        $this->link['operationRef'] = $operationRef;

        return $this;
    }

    /**
     * Map a parameter of the target operation to a value or runtime expression.
     *
     * @param string $name  Name of the parameter on the target operation.
     * @param mixed  $value Constant value or runtime expression (e.g. `'$response.body#/id'`).
     * @return self
     */
    public function parameter(string $name, mixed $value): self
    {
        $parameters = $this->link['parameters'] ?? [];

        if (!is_array($parameters)) {
            $parameters = [];
        }

        $parameters[$name] = $value;
        $this->link['parameters'] = $parameters;

        return $this;
    }

    /**
     * Set a literal value or runtime expression to use as the target operation's request body.
     *
     * @param mixed $requestBody Constant value or runtime expression.
     * @return self
     */
    public function requestBody(mixed $requestBody): self
    {
        $this->link['requestBody'] = $requestBody;

        return $this;
    }

    /**
     * Set a description of the link, accepting CommonMark.
     *
     * @param string $description Description of the link and its purpose.
     * @return self
     */
    public function description(string $description): self
    {
        $this->link['description'] = $description;

        return $this;
    }

    /**
     * Set a server to use when following the link.
     *
     * @param ServerBuilder $server Configured server builder overriding the target operation's server.
     * @return self
     */
    public function server(ServerBuilder $server): self
    {
        $this->link['server'] = $server->toArray();

        return $this;
    }

    /**
     * Set an arbitrary vendor extension or additional field on the link object.
     *
     * @param string $key   Field key, conventionally prefixed with `x-` for extensions.
     * @param mixed  $value Field value.
     * @return self
     */
    public function extension(string $key, mixed $value): self
    {
        $this->link[$key] = $value;

        return $this;
    }

    /**
     * Serialize the link object to the array structure expected by the OpenAPI specification.
     *
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return $this->link;
    }
}
