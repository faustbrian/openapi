<?php declare(strict_types=1);

namespace Cline\OpenApi\Builders;

use function is_array;

/**
 * Fluent builder for an OpenAPI Server Object.
 *
 * Describes the connectivity information for a server hosting the API.
 * Servers may be declared at the document level, on path items, or on
 * individual operations. Variables in the URL template are substituted
 * via {@see variable()}.
 *
 * ```php
 * $server = OpenApi::server()
 *     ->url('https://{environment}.api.example.com/v1')
 *     ->description('Production and staging API server.')
 *     ->variable('environment', OpenApi::serverVariable()
 *         ->default('production')
 *         ->enum('production', 'staging')
 *     );
 * ```
 *
 * @see https://spec.openapis.org/oas/v3.1.0#server-object
 */
final class ServerBuilder
{
    /**
     * Accumulated server definition fields.
     *
     * @var array<string, mixed>
     */
    private array $server = [];

    /**
     * Set the URL of the server, optionally using variable template syntax (e.g. `{environment}`).
     *
     * @param string $url Absolute or relative URL to the server. May contain `{variable}` placeholders.
     * @return self
     */
    public function url(string $url): self
    {
        $this->server['url'] = $url;

        return $this;
    }

    /**
     * Set a description of the server, accepting CommonMark.
     *
     * @param string $description Human-readable explanation of the server's role or environment.
     * @return self
     */
    public function description(string $description): self
    {
        $this->server['description'] = $description;

        return $this;
    }

    /**
     * Add a server variable definition for a placeholder in the URL template.
     *
     * @param string                $name     Variable name as it appears in the URL template (without braces).
     * @param ServerVariableBuilder $variable Configured server variable builder.
     * @return self
     */
    public function variable(string $name, ServerVariableBuilder $variable): self
    {
        $variables = $this->server['variables'] ?? [];

        if (!is_array($variables)) {
            $variables = [];
        }

        $variables[$name] = $variable->toArray();
        $this->server['variables'] = $variables;

        return $this;
    }

    /**
     * Serialize the server object to the array structure expected by the OpenAPI specification.
     *
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return $this->server;
    }
}
