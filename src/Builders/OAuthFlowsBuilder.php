<?php declare(strict_types=1);

namespace Cline\OpenApi\Builders;

/**
 * Fluent builder for an OpenAPI OAuth Flows Object.
 *
 * Groups the supported OAuth 2.0 authorization flows for a security scheme of
 * type `oauth2`. Each flow type — implicit, password, clientCredentials, and
 * authorizationCode — is optional and configured via its own {@see OAuthFlowBuilder}.
 *
 * ```php
 * $flows = OpenApi::oauthFlows()
 *     ->authorizationCode(
 *         OpenApi::oauthFlow()
 *             ->authorizationUrl('https://auth.example.com/authorize')
 *             ->tokenUrl('https://auth.example.com/token')
 *             ->scope('read:customers', 'Read customer records')
 *     );
 * ```
 *
 * @see https://spec.openapis.org/oas/v3.1.0#oauth-flows-object
 */
final class OAuthFlowsBuilder
{
    /**
     * Accumulated OAuth flows definition keyed by flow type name.
     *
     * @var array<string, mixed>
     */
    private array $flows = [];

    /**
     * Configure the implicit OAuth flow.
     *
     * @param OAuthFlowBuilder $flow Configured flow builder with scopes and authorization URL.
     * @return self
     */
    public function implicit(OAuthFlowBuilder $flow): self
    {
        $this->flows['implicit'] = $flow->toArray();

        return $this;
    }

    /**
     * Configure the resource owner password credentials flow.
     *
     * @param OAuthFlowBuilder $flow Configured flow builder with scopes, authorization URL, and token URL.
     * @return self
     */
    public function password(OAuthFlowBuilder $flow): self
    {
        $this->flows['password'] = $flow->toArray();

        return $this;
    }

    /**
     * Configure the client credentials flow.
     *
     * @param OAuthFlowBuilder $flow Configured flow builder with scopes and token URL.
     * @return self
     */
    public function clientCredentials(OAuthFlowBuilder $flow): self
    {
        $this->flows['clientCredentials'] = $flow->toArray();

        return $this;
    }

    /**
     * Configure the authorization code flow.
     *
     * @param OAuthFlowBuilder $flow Configured flow builder with scopes, authorization URL, and token URL.
     * @return self
     */
    public function authorizationCode(OAuthFlowBuilder $flow): self
    {
        $this->flows['authorizationCode'] = $flow->toArray();

        return $this;
    }

    /**
     * Serialize the OAuth flows object to the array structure expected by the OpenAPI specification.
     *
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return $this->flows;
    }
}
