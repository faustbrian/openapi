<?php declare(strict_types=1);

namespace Cline\OpenApi\Builders;

use Cline\OpenApi\Enums\SecuritySchemeType;

/**
 * Fluent builder for an OpenAPI Security Scheme Object.
 *
 * Configures a reusable security scheme to be registered under
 * `components.securitySchemes`. The scheme type — HTTP, API key, mutual TLS,
 * OAuth 2.0, or OpenID Connect — is required and provided via the constructor.
 *
 * ```php
 * $scheme = OpenApi::securityScheme(SecuritySchemeType::Http)
 *     ->scheme('bearer')
 *     ->bearerFormat('JWT')
 *     ->description('Authenticate with a JWT issued by the authorization server.');
 * ```
 *
 * @see https://spec.openapis.org/oas/v3.1.0#security-scheme-object
 */
final class SecuritySchemeBuilder
{
    /**
     * Accumulated security scheme definition fields.
     *
     * Pre-populated with the `type` field from the constructor.
     *
     * @var array<string, mixed>
     */
    private array $definition;

    /**
     * Create a security scheme builder for the given scheme type.
     *
     * @param SecuritySchemeType $type The security scheme type (e.g. `SecuritySchemeType::Http`).
     */
    public function __construct(SecuritySchemeType $type)
    {
        $this->definition = ['type' => $type->value];
    }

    /**
     * Set the HTTP authorization scheme name for `http` type schemes.
     *
     * Common values: `'bearer'`, `'basic'`, `'digest'`.
     *
     * @param string $scheme HTTP authentication scheme as registered in the IANA registry.
     * @return self
     */
    public function scheme(string $scheme): self
    {
        $this->definition['scheme'] = $scheme;

        return $this;
    }

    /**
     * Set a description of the security scheme, accepting CommonMark.
     *
     * @param string $description Human-readable explanation of the scheme and how to obtain credentials.
     * @return self
     */
    public function description(string $description): self
    {
        $this->definition['description'] = $description;

        return $this;
    }

    /**
     * Set the name of the API key for `apiKey` type schemes.
     *
     * @param string $name Header or query parameter name carrying the API key.
     * @return self
     */
    public function name(string $name): self
    {
        $this->definition['name'] = $name;

        return $this;
    }

    /**
     * Set the location of the API key for `apiKey` type schemes.
     *
     * Allowed values: `'header'`, `'query'`, `'cookie'`.
     *
     * @param string $location Location where the API key is passed.
     * @return self
     */
    public function in(string $location): self
    {
        $this->definition['in'] = $location;

        return $this;
    }

    /**
     * Set the bearer token format hint for `http` type schemes using `bearer`.
     *
     * @param string $bearerFormat Format hint for tooling (e.g. `'JWT'`).
     * @return self
     */
    public function bearerFormat(string $bearerFormat): self
    {
        $this->definition['bearerFormat'] = $bearerFormat;

        return $this;
    }

    /**
     * Set the OpenID Connect URL for `openIdConnect` type schemes.
     *
     * @param string $openIdConnectUrl URL to the OpenID Connect discovery document.
     * @return self
     */
    public function openIdConnectUrl(string $openIdConnectUrl): self
    {
        $this->definition['openIdConnectUrl'] = $openIdConnectUrl;

        return $this;
    }

    /**
     * Set the OAuth 2.0 flows for `oauth2` type schemes.
     *
     * @param OAuthFlowsBuilder $flows Configured flows builder containing one or more flow types.
     * @return self
     */
    public function flows(OAuthFlowsBuilder $flows): self
    {
        $this->definition['flows'] = $flows->toArray();

        return $this;
    }

    /**
     * Serialize the security scheme object to the array structure expected by the OpenAPI specification.
     *
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return $this->definition;
    }
}
