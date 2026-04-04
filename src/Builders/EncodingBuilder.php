<?php declare(strict_types=1);

namespace Cline\OpenApi\Builders;

use function is_array;

/**
 * Fluent builder for an OpenAPI Encoding Object.
 *
 * Describes the encoding serialization strategy for a single property within a
 * multipart request body or `application/x-www-form-urlencoded` payload. Attach
 * encoding objects to a {@see MediaTypeBuilder} via its `encoding()` method.
 *
 * @see https://spec.openapis.org/oas/v3.1.0#encoding-object
 */
final class EncodingBuilder
{
    /**
     * Accumulated encoding definition fields.
     *
     * @var array<string, mixed>
     */
    private array $encoding = [];

    /**
     * Set the Content-Type used to encode the property value.
     *
     * Defaults to `application/octet-stream` for binary properties or
     * `text/plain` for other types when omitted.
     *
     * @param string $contentType MIME type string (e.g. `'image/png'`, `'application/json'`).
     * @return self
     */
    public function contentType(string $contentType): self
    {
        $this->encoding['contentType'] = $contentType;

        return $this;
    }

    /**
     * Add a header to include with the encoded property part in multipart requests.
     *
     * @param string        $name   Header name (e.g. `'Content-Disposition'`).
     * @param HeaderBuilder $header Configured header builder.
     * @return self
     */
    public function header(string $name, HeaderBuilder $header): self
    {
        $headers = $this->encoding['headers'] ?? [];

        if (!is_array($headers)) {
            $headers = [];
        }

        $headers[$name] = $header->toArray();
        $this->encoding['headers'] = $headers;

        return $this;
    }

    /**
     * Set the serialization style for the property value.
     *
     * @param string $style OpenAPI style value (e.g. `'form'`, `'spaceDelimited'`, `'pipeDelimited'`).
     * @return self
     */
    public function style(string $style): self
    {
        $this->encoding['style'] = $style;

        return $this;
    }

    /**
     * Control whether array/object values generate separate parameters for each value.
     *
     * @param bool $explode When `true`, array items or object properties are each serialized separately.
     * @return self
     */
    public function explode(bool $explode = true): self
    {
        $this->encoding['explode'] = $explode;

        return $this;
    }

    /**
     * Allow reserved RFC 3986 characters to be included without percent-encoding.
     *
     * @param bool $allowReserved When `true`, characters such as `:/?#[]@` are passed through unencoded.
     * @return self
     */
    public function allowReserved(bool $allowReserved = true): self
    {
        $this->encoding['allowReserved'] = $allowReserved;

        return $this;
    }

    /**
     * Serialize the encoding object to the array structure expected by the OpenAPI specification.
     *
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return $this->encoding;
    }
}
