<?php declare(strict_types=1);

namespace Cline\OpenApi\Enums;

/**
 * Enumeration of OpenAPI security scheme types.
 *
 * Identifies the authentication mechanism used by a security scheme declared
 * under `components.securitySchemes`. Used by
 * {@see \Cline\OpenApi\Builders\SecuritySchemeBuilder} to populate the `type` field.
 *
 * @see https://spec.openapis.org/oas/v3.1.0#security-scheme-object
 */
enum SecuritySchemeType: string
{
    /** API key passed in a header, query parameter, or cookie. */
    case ApiKey = 'apiKey';

    /** HTTP authentication using a registered scheme such as `bearer` or `basic`. */
    case Http = 'http';

    /** Mutual TLS authentication using client certificates. */
    case MutualTls = 'mutualTLS';

    /** OAuth 2.0 authorization framework with configurable flows. */
    case OAuth2 = 'oauth2';

    /** OpenID Connect discovery-based authentication. */
    case OpenIdConnect = 'openIdConnect';
}
