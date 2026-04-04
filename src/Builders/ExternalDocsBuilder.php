<?php declare(strict_types=1);

namespace Cline\OpenApi\Builders;

/**
 * Fluent builder for an OpenAPI External Documentation Object.
 *
 * Attaches a link to additional external documentation to a schema, operation,
 * tag, or the root API document. The description is omitted from the output
 * when an empty string is provided.
 *
 * ```php
 * $externalDocs = OpenApi::externalDocs('Find more information here.', 'https://docs.example.com');
 * ```
 *
 * @see https://spec.openapis.org/oas/v3.1.0#external-documentation-object
 */
final class ExternalDocsBuilder
{
    /**
     * Accumulated external documentation fields.
     *
     * @var array<string, mixed>
     */
    private array $externalDocs;

    /**
     * Create an external documentation object.
     *
     * @param string $description Optional description of the external documentation. Omitted from
     *                            the output when empty.
     * @param string $url         URL of the external documentation. Must be a valid absolute URL.
     */
    public function __construct(string $description, string $url)
    {
        $this->externalDocs = ['url' => $url];

        if ($description === '') {
            return;
        }

        $this->externalDocs['description'] = $description;
    }

    /**
     * Serialize the external documentation object to the array structure expected by the OpenAPI specification.
     *
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return $this->externalDocs;
    }
}
