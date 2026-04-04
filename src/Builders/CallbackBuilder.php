<?php declare(strict_types=1);

namespace Cline\OpenApi\Builders;

use function is_array;

/**
 * Fluent builder for an OpenAPI Callback Object.
 *
 * A callback defines a set of out-of-band requests that the API server may
 * initiate in response to a trigger condition. Each callback entry maps a
 * runtime expression (evaluated against the parent request/response) to a
 * path item describing the callback request and its expected responses.
 *
 * ```php
 * $callback = OpenApi::callback()
 *     ->expression('{$request.body#/callbackUrl}', 'post',
 *         OpenApi::operation()
 *             ->requestBody(OpenApi::requestBody()->jsonContent(OpenApi::schema()->object()))
 *             ->response('200', OpenApi::response('Callback acknowledged.'))
 *     );
 * ```
 *
 * @see https://spec.openapis.org/oas/v3.1.0#callback-object
 */
final class CallbackBuilder
{
    /**
     * Accumulated callback path item definitions, keyed by runtime expression.
     *
     * @var array<string, mixed>
     */
    private array $callback = [];

    /**
     * Add a single-operation callback path item using a runtime expression and HTTP method.
     *
     * This is a shorthand that wraps the given operation in a new {@see PathItemBuilder}.
     * Use `pathItem()` directly when you need shared parameters or multiple methods on the
     * same callback expression.
     *
     * @param string           $expression Runtime expression evaluated against the parent operation's
     *                                     request or response (e.g. `'{$request.body#/callbackUrl}'`).
     * @param string           $method     HTTP method for the callback request (e.g. `'post'`).
     * @param OperationBuilder $operation  Configured operation builder describing the callback request.
     * @return self
     */
    public function expression(string $expression, string $method, OperationBuilder $operation): self
    {
        return $this->pathItem(
            $expression,
            new PathItemBuilder()->operation($method, $operation),
        );
    }

    /**
     * Add a fully configured path item mapped to a runtime expression.
     *
     * If a path item has already been registered for the given expression, the new
     * path item's fields are merged into the existing definition.
     *
     * @param string          $expression Runtime expression evaluated against the parent operation's
     *                                    request or response.
     * @param PathItemBuilder $pathItem   Configured path item builder.
     * @return self
     */
    public function pathItem(string $expression, PathItemBuilder $pathItem): self
    {
        $existing = $this->callback[$expression] ?? [];

        if (!is_array($existing)) {
            $existing = [];
        }

        /** @var array<string, mixed> $pathItemArray */
        $pathItemArray = $pathItem->toArray();
        $this->callback[$expression] = [...$existing, ...$pathItemArray];

        return $this;
    }

    /**
     * Serialize the callback to the array structure expected by the OpenAPI specification.
     *
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return $this->callback;
    }
}
