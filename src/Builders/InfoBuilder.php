<?php declare(strict_types=1);

namespace Cline\OpenApi\Builders;

use function array_replace_recursive;

/**
 * Fluent builder for the OpenAPI Info Object.
 *
 * Provides metadata about the API including title, version, description, and
 * licensing information. The info object is required at the root of every
 * OpenAPI document.
 *
 * ```php
 * $info = OpenApi::info()
 *     ->title('Customers API')
 *     ->version('1.0.0')
 *     ->description('Manage customer records.')
 *     ->contact(OpenApi::contact()->email('support@example.com'))
 *     ->license(OpenApi::license()->name('MIT'));
 * ```
 *
 * @see https://spec.openapis.org/oas/v3.1.0#info-object
 */
final class InfoBuilder
{
    /**
     * Accumulated info object fields.
     *
     * @var array<string, mixed>
     */
    private array $info = [];

    /**
     * Set the title of the API.
     *
     * @param string $title Human-readable name of the API.
     * @return self
     */
    public function title(string $title): self
    {
        $this->info['title'] = $title;

        return $this;
    }

    /**
     * Set the version of the API.
     *
     * @param string $version SemVer or date-based version string (e.g. `'1.0.0'`).
     * @return self
     */
    public function version(string $version): self
    {
        $this->info['version'] = $version;

        return $this;
    }

    /**
     * Set a short summary of the API.
     *
     * @param string $summary One-line description of the API.
     * @return self
     */
    public function summary(string $summary): self
    {
        $this->info['summary'] = $summary;

        return $this;
    }

    /**
     * Set a description of the API, accepting CommonMark.
     *
     * @param string $description Detailed description of the API.
     * @return self
     */
    public function description(string $description): self
    {
        $this->info['description'] = $description;

        return $this;
    }

    /**
     * Set the URL to the Terms of Service for the API.
     *
     * @param string $termsOfService Absolute URL to the Terms of Service document.
     * @return self
     */
    public function termsOfService(string $termsOfService): self
    {
        $this->info['termsOfService'] = $termsOfService;

        return $this;
    }

    /**
     * Set the contact information for the API.
     *
     * @param ContactBuilder $contact Configured contact builder.
     * @return self
     */
    public function contact(ContactBuilder $contact): self
    {
        $this->info['contact'] = $contact->toArray();

        return $this;
    }

    /**
     * Set the license information for the API.
     *
     * @param LicenseBuilder $license Configured license builder.
     * @return self
     */
    public function license(LicenseBuilder $license): self
    {
        $this->info['license'] = $license->toArray();

        return $this;
    }

    /**
     * Set an arbitrary vendor extension or additional field on the info object.
     *
     * @param string $key   Field key, conventionally prefixed with `x-` for extensions.
     * @param mixed  $value Field value.
     * @return self
     */
    public function extension(string $key, mixed $value): self
    {
        $this->info[$key] = $value;

        return $this;
    }

    /**
     * Deep-merge a raw array fragment into the info object.
     *
     * @param array<string, mixed> $fragment Raw key-value pairs to merge.
     * @return self
     */
    public function merge(array $fragment): self
    {
        /** @var array<string, mixed> $merged */
        $merged = array_replace_recursive($this->info, $fragment);
        $this->info = $merged;

        return $this;
    }

    /**
     * Serialize the info object to the array structure expected by the OpenAPI specification.
     *
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return $this->info;
    }
}
