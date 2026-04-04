<?php declare(strict_types=1);

namespace Cline\OpenApi\Builders;

/**
 * Fluent builder for an OpenAPI License Object.
 *
 * Describes the license applied to the API. Used inside {@see InfoBuilder}
 * via its `license()` method.
 *
 * @see https://spec.openapis.org/oas/v3.1.0#license-object
 */
final class LicenseBuilder
{
    /**
     * Accumulated license fields.
     *
     * @var array<string, mixed>
     */
    private array $license = [];

    /**
     * Set the license name.
     *
     * @param string $name SPDX license expression or a custom name (e.g. `'MIT'`, `'Apache 2.0'`).
     * @return self
     */
    public function name(string $name): self
    {
        $this->license['name'] = $name;

        return $this;
    }

    /**
     * Set the SPDX license identifier.
     *
     * Mutually exclusive with `url()` per the OpenAPI 3.1 specification.
     *
     * @param string $identifier SPDX expression (e.g. `'MIT'`, `'Apache-2.0'`).
     * @return self
     */
    public function identifier(string $identifier): self
    {
        $this->license['identifier'] = $identifier;

        return $this;
    }

    /**
     * Set a URL to the full license text.
     *
     * Mutually exclusive with `identifier()` per the OpenAPI 3.1 specification.
     *
     * @param string $url Absolute URL to the license document.
     * @return self
     */
    public function url(string $url): self
    {
        $this->license['url'] = $url;

        return $this;
    }

    /**
     * Serialize the license object to the array structure expected by the OpenAPI specification.
     *
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return $this->license;
    }
}
