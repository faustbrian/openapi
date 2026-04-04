<?php declare(strict_types=1);

namespace Cline\OpenApi\Builders;

/**
 * Fluent builder for an OpenAPI Tag Object.
 *
 * Defines a tag used to group operations in the root `tags` array of the
 * OpenAPI document. Tags referenced by operations without a corresponding root
 * tag declaration are allowed, but explicit declarations enable descriptions
 * and external documentation links to appear in generated API documentation.
 *
 * ```php
 * $tag = OpenApi::tag('Customers')
 *     ->description('Operations for managing customer records.')
 *     ->externalDocs(OpenApi::externalDocs('Customer guide', 'https://docs.example.com/customers'));
 * ```
 *
 * @see https://spec.openapis.org/oas/v3.1.0#tag-object
 */
final class TagBuilder
{
    /**
     * Accumulated tag definition fields.
     *
     * Pre-populated with the `name` field from the constructor.
     *
     * @var array<string, mixed>
     */
    private array $tag;

    /**
     * Create a tag builder with the given tag name.
     *
     * @param string $name Tag name as referenced by operations via their `tags` array.
     */
    public function __construct(string $name)
    {
        $this->tag = ['name' => $name];
    }

    /**
     * Set a description for the tag, accepting CommonMark.
     *
     * @param string $description Human-readable explanation of what operations in this tag represent.
     * @return self
     */
    public function description(string $description): self
    {
        $this->tag['description'] = $description;

        return $this;
    }

    /**
     * Attach a link to external documentation for this tag.
     *
     * @param ExternalDocsBuilder $externalDocs Configured external documentation builder.
     * @return self
     */
    public function externalDocs(ExternalDocsBuilder $externalDocs): self
    {
        $this->tag['externalDocs'] = $externalDocs->toArray();

        return $this;
    }

    /**
     * Serialize the tag object to the array structure expected by the OpenAPI specification.
     *
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return $this->tag;
    }
}
