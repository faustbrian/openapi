<?php declare(strict_types=1);

namespace Cline\OpenApi\Builders;

use function is_array;

/**
 * Fluent builder for an OpenAPI OAuth Flow Object.
 *
 * Configures a single OAuth 2.0 authorization flow, including the
 * authorization endpoint, token endpoint, optional refresh endpoint,
 * and the set of available scopes. Used inside {@see OAuthFlowsBuilder}
 * to define one or more flow types (implicit, password, clientCredentials,
 * authorizationCode).
 *
 * ```php
 * $flow = OpenApi::oauthFlow()
 *     ->authorizationUrl('https://auth.example.com/authorize')
 *     ->tokenUrl('https://auth.example.com/token')
 *     ->scope('read:customers', 'Read customer records')
 *     ->scope('write:customers', 'Create and update customer records');
 * ```
 *
 * @see https://spec.openapis.org/oas/v3.1.0#oauth-flow-object
 */
final class OAuthFlowBuilder
{
    /**
     * Accumulated OAuth flow fields.
     *
     * @var array<string, mixed>
     */
    private array $flow = [];

    /**
     * Set the URL of the authorization endpoint.
     *
     * Required for `implicit` and `authorizationCode` flows.
     *
     * @param string $authorizationUrl Absolute URL of the authorization server's authorization endpoint.
     * @return self
     */
    public function authorizationUrl(string $authorizationUrl): self
    {
        $this->flow['authorizationUrl'] = $authorizationUrl;

        return $this;
    }

    /**
     * Set the URL of the token endpoint.
     *
     * Required for `password`, `clientCredentials`, and `authorizationCode` flows.
     *
     * @param string $tokenUrl Absolute URL of the authorization server's token endpoint.
     * @return self
     */
    public function tokenUrl(string $tokenUrl): self
    {
        $this->flow['tokenUrl'] = $tokenUrl;

        return $this;
    }

    /**
     * Set the URL of the token refresh endpoint.
     *
     * @param string $refreshUrl Absolute URL used to obtain refreshed access tokens.
     * @return self
     */
    public function refreshUrl(string $refreshUrl): self
    {
        $this->flow['refreshUrl'] = $refreshUrl;

        return $this;
    }

    /**
     * Add a named scope to this OAuth flow.
     *
     * Scopes map to permissions that clients may request during authorization.
     * Each call appends one scope; call repeatedly to add multiple scopes.
     *
     * @param string $name        Scope name as recognized by the authorization server (e.g. `'read:users'`).
     * @param string $description Human-readable description of what the scope grants.
     * @return self
     */
    public function scope(string $name, string $description): self
    {
        $scopes = $this->flow['scopes'] ?? [];

        if (!is_array($scopes)) {
            $scopes = [];
        }

        $scopes[$name] = $description;
        $this->flow['scopes'] = $scopes;

        return $this;
    }

    /**
     * Serialize the OAuth flow object to the array structure expected by the OpenAPI specification.
     *
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return $this->flow;
    }
}
