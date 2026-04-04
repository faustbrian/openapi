<?php declare(strict_types=1);

namespace Cline\OpenApi\Support;

use function array_replace;

/**
 * @psalm-immutable
 */
final readonly class GeneratedComponents
{
    /**
     * @param array<string, array<string, mixed>> $schemas
     */
    public function __construct(
        public array $schemas = [],
    ) {}

    public function merge(self $components): self
    {
        return new self(
            schemas: array_replace($this->schemas, $components->schemas),
        );
    }
}
