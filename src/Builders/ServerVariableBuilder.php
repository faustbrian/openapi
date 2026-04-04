<?php declare(strict_types=1);

namespace Cline\OpenApi\Builders;

/**
 * Fluent builder for an OpenAPI Server Variable Object.
 *
 * Describes a substitution variable used in a server URL template. The default
 * value is required by the OpenAPI specification. An enumeration of allowed
 * values can optionally restrict which substitutions are valid.
 *
 * ```php
 * $variable = OpenApi::serverVariable()
 *     ->default('v1')
 *     ->enum('v1', 'v2')
 *     ->description('API version prefix.');
 * ```
 *
 * @see https://spec.openapis.org/oas/v3.1.0#server-variable-object
 */
final class ServerVariableBuilder
{
    /**
     * Accumulated server variable definition fields.
     *
     * @var array<string, mixed>
     */
    private array $variable = [];

    /**
     * Set the default value used when the variable is not substituted.
     *
     * Required by the OpenAPI specification. Must be one of the `enum` values
     * when an enumeration is declared.
     *
     * @param string $default Default substitution value.
     * @return self
     */
    public function default(string $default): self
    {
        $this->variable['default'] = $default;

        return $this;
    }

    /**
     * Restrict the variable to an enumeration of allowed substitution values.
     *
     * @param string ...$values Allowed values; the default must be one of these.
     * @return self
     */
    public function enum(string ...$values): self
    {
        $this->variable['enum'] = $values;

        return $this;
    }

    /**
     * Set a description for the server variable, accepting CommonMark.
     *
     * @param string $description Human-readable explanation of the variable's purpose and allowed values.
     * @return self
     */
    public function description(string $description): self
    {
        $this->variable['description'] = $description;

        return $this;
    }

    /**
     * Serialize the server variable object to the array structure expected by the OpenAPI specification.
     *
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return $this->variable;
    }
}
