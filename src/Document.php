<?php declare(strict_types=1);

namespace Cline\OpenApi;

use const JSON_PRETTY_PRINT;
use const JSON_THROW_ON_ERROR;
use const JSON_UNESCAPED_SLASHES;

use function json_encode;

/**
 * @psalm-immutable
 */
final readonly class Document
{
    /**
     * @param array<string, mixed> $document
     */
    public function __construct(
        private array $document,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return $this->document;
    }

    public function toJson(int $flags = JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES): string
    {
        return json_encode($this->document, $flags | JSON_THROW_ON_ERROR);
    }
}
