<?php declare(strict_types=1);

namespace Cline\OpenApi\Support;

use function sprintf;

/**
 * @psalm-immutable
 */
final readonly class Reference
{
    public function __construct(
        public string $name,
        public string $componentType = 'schemas',
    ) {}

    /**
     * @return array<string, string>
     */
    public function toArray(): array
    {
        return ['$ref' => sprintf('#/components/%s/%s', $this->componentType, $this->name)];
    }
}
