<?php declare(strict_types=1);

namespace Cline\OpenApi\Builders;

/**
 * Fluent builder for an OpenAPI Contact Object.
 *
 * Provides contact information for the exposed API, typically embedded inside
 * the {@see InfoBuilder}. All fields are optional.
 *
 * @see https://spec.openapis.org/oas/v3.1.0#contact-object
 */
final class ContactBuilder
{
    /**
     * Accumulated contact fields.
     *
     * @var array<string, mixed>
     */
    private array $contact = [];

    /**
     * Set the identifying name of the contact person or organization.
     *
     * @param string $name Display name (e.g. `'API Support'`).
     * @return self
     */
    public function name(string $name): self
    {
        $this->contact['name'] = $name;

        return $this;
    }

    /**
     * Set the URL pointing to the contact information.
     *
     * @param string $url Absolute URL (e.g. `'https://www.example.com/support'`).
     * @return self
     */
    public function url(string $url): self
    {
        $this->contact['url'] = $url;

        return $this;
    }

    /**
     * Set the email address of the contact person or organization.
     *
     * @param string $email Valid email address (e.g. `'support@example.com'`).
     * @return self
     */
    public function email(string $email): self
    {
        $this->contact['email'] = $email;

        return $this;
    }

    /**
     * Serialize the contact object to an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return $this->contact;
    }
}
