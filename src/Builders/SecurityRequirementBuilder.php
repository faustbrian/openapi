<?php declare(strict_types=1);

namespace Cline\OpenApi\Builders;

/**
 * Fluent builder for an OpenAPI Security Requirement Object.
 *
 * Associates a security scheme name with the list of OAuth scopes required by
 * the operation. For non-OAuth schemes (e.g. HTTP bearer), pass an empty scope
 * list. Multiple requirements in the same `security` array are treated as AND
 * conditions; multiple entries in the parent array are treated as OR conditions.
 *
 * ```php
 * // Bearer token with no scopes:
 * $req = OpenApi::securityRequirement('bearerAuth');
 *
 * // OAuth2 with scopes:
 * $req = OpenApi::securityRequirement('oauth2', ['read:customers', 'write:customers']);
 * ```
 *
 * @see https://spec.openapis.org/oas/v3.1.0#security-requirement-object
 */
final class SecurityRequirementBuilder
{
    /**
     * Security requirement map keyed by scheme name with a list of required scopes.
     *
     * @var array<string, list<string>>
     */
    private array $requirement = [];

    /**
     * Create a security requirement for the given scheme and optional scopes.
     *
     * @param string        $name   Name of the security scheme as declared in `components.securitySchemes`.
     * @param list<string>  $scopes OAuth 2.0 scopes required by this scheme. Use an empty array for non-OAuth schemes.
     */
    public function __construct(string $name, array $scopes = [])
    {
        $this->requirement[$name] = $scopes;
    }

    /**
     * Serialize the security requirement to the array structure expected by the OpenAPI specification.
     *
     * @return array<string, list<string>>
     */
    public function toArray(): array
    {
        return $this->requirement;
    }
}
