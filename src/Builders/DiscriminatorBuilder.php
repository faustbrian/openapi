<?php declare(strict_types=1);

namespace Cline\OpenApi\Builders;

use function is_array;

final class DiscriminatorBuilder
{
    /** @var array<string, mixed> */
    private array $discriminator;

    public function __construct(string $propertyName)
    {
        $this->discriminator = ['propertyName' => $propertyName];
    }

    public function mapping(string $value, string $reference): self
    {
        $mappings = $this->discriminator['mapping'] ?? [];

        if (!is_array($mappings)) {
            $mappings = [];
        }

        $mappings[$value] = $reference;
        $this->discriminator['mapping'] = $mappings;

        return $this;
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return $this->discriminator;
    }
}
