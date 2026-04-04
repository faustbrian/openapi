<?php declare(strict_types=1);

namespace Cline\OpenApi\Builders;

use function array_replace_recursive;
use function is_array;
use function sprintf;

/**
 * Fluent builder for an OpenAPI Operation Object.
 *
 * Describes a single API operation on a path. Used inside {@see PathItemBuilder}
 * to attach an operation to a specific HTTP method. An operation includes its
 * identifier, parameters, request body, responses, callbacks, security
 * requirements, and metadata such as tags and deprecation status.
 *
 * ```php
 * $operation = OpenApi::operation()
 *     ->operationId('listCustomers')
 *     ->tag('Customers')
 *     ->summary('List all customers')
 *     ->parameterObject(OpenApi::parameter('page', ParameterLocation::Query)->schema(OpenApi::schema()->integer()))
 *     ->response('200', OpenApi::response('OK')->jsonContent(OpenApi::schema()->arrayOf(OpenApi::ref('Customer'))));
 * ```
 *
 * @see https://spec.openapis.org/oas/v3.1.0#operation-object
 */
final class OperationBuilder
{
    /**
     * Accumulated operation definition fields.
     *
     * @var array<string, mixed>
     */
    private array $operation = [];

    /**
     * Set a unique identifier for this operation across the entire document.
     *
     * @param string $operationId Unique string used to identify the operation.
     * @return self
     */
    public function operationId(string $operationId): self
    {
        $this->operation['operationId'] = $operationId;

        return $this;
    }

    /**
     * Set a short, human-readable summary of the operation.
     *
     * @param string $summary One-line description of the operation's purpose.
     * @return self
     */
    public function summary(string $summary): self
    {
        $this->operation['summary'] = $summary;

        return $this;
    }

    /**
     * Set a verbose description of the operation, accepting CommonMark.
     *
     * @param string $description Detailed explanation of the operation's behavior.
     * @return self
     */
    public function description(string $description): self
    {
        $this->operation['description'] = $description;

        return $this;
    }

    /**
     * Mark the operation as deprecated.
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
     * Attach a link to external documentation for this operation.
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
     * Add a tag name to group this operation in documentation tools.
     *
     * Each call appends one tag; call repeatedly for multiple tags.
     *
     * @param string $tag Tag name as declared in the root `tags` array.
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
     * Add an inline parameter definition to this operation.
     *
     * Each call appends one parameter; call repeatedly to add path, query,
     * header, or cookie parameters. Parameters declared here override any
     * path-level parameters with the same name and location.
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
     * Add a `$ref` pointer to a reusable parameter under `components.parameters`.
     *
     * @param string $name Component name as registered under `components.parameters`.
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
     * Set the request body definition for this operation.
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
     * Set a `$ref` pointer to a reusable request body under `components.requestBodies`.
     *
     * @param string $name Component name as registered under `components.requestBodies`.
     * @return self
     */
    public function requestBodyReference(string $name): self
    {
        $this->operation['requestBody'] = ['$ref' => sprintf('#/components/requestBodies/%s', $name)];

        return $this;
    }

    /**
     * Add an inline response definition keyed by HTTP status code.
     *
     * Use `'default'` as the status to define a catch-all response.
     *
     * @param string          $status   HTTP status code (e.g. `'200'`, `'404'`) or `'default'`.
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

        return $this;
    }

    /**
     * Add a `$ref` pointer to a reusable response, keyed by HTTP status code.
     *
     * @param string $status HTTP status code (e.g. `'200'`, `'404'`) or `'default'`.
     * @param string $name   Component name as registered under `components.responses`.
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
     * Add a callback definition to this operation.
     *
     * @param string          $name     Identifier for this callback in the `callbacks` map.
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
     * Override the document-level security requirements for this operation.
     *
     * Pass an empty array to mark the operation as publicly accessible,
     * overriding any global security declared on the API version.
     *
     * @param list<array<string, list<string>>> $security Security requirement objects.
     * @return self
     */
    public function security(array $security): self
    {
        $this->operation['security'] = $security;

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
     * Deep-merge a raw array fragment into the operation object.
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
     * Serialize the operation object to the array structure expected by the OpenAPI specification.
     *
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return $this->operation;
    }
}
