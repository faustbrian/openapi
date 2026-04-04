<?php declare(strict_types=1);

namespace Cline\OpenApi;

use const JSON_PRETTY_PRINT;
use const JSON_THROW_ON_ERROR;
use const JSON_UNESCAPED_SLASHES;

use function json_encode;

/**
 * Immutable value object representing a fully assembled OpenAPI document.
 *
 * Produced by {@see Generator::generate()} after all specifications have been described, all `$ref` references have
 * been validated, and the document structure has been finalized. Exposes the document as a PHP array or a JSON string
 * suitable for serving or writing to disk.
 *
 * @psalm-immutable
 */
final readonly class Document
{
    /**
     * Create a document from its assembled array representation.
     *
     * @param array<string, mixed> $document Fully assembled OpenAPI 3.1 document structure.
     */
    public function __construct(
        private array $document,
    ) {}

    /**
     * Return the document as a PHP array.
     *
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return $this->document;
    }

    /**
     * Serialize the document to a JSON string.
     *
     * Defaults to pretty-printed output with unescaped slashes for readability. Always throws on encoding failure via
     * `JSON_THROW_ON_ERROR`.
     *
     * @param  int    $flags Additional `json_encode` flags merged with `JSON_THROW_ON_ERROR`.
     * @return string JSON-encoded OpenAPI document.
     */
    public function toJson(int $flags = JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES): string
    {
        return json_encode($this->document, $flags | JSON_THROW_ON_ERROR);
    }
}
