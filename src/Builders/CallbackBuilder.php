<?php declare(strict_types=1);

namespace Cline\OpenApi\Builders;

use function is_array;

final class CallbackBuilder
{
    /** @var array<string, mixed> */
    private array $callback = [];

    public function expression(string $expression, string $method, OperationBuilder $operation): self
    {
        return $this->pathItem(
            $expression,
            new PathItemBuilder()->operation($method, $operation),
        );
    }

    public function pathItem(string $expression, PathItemBuilder $pathItem): self
    {
        $existing = $this->callback[$expression] ?? [];

        if (!is_array($existing)) {
            $existing = [];
        }

        /** @var array<string, mixed> $pathItemArray */
        $pathItemArray = $pathItem->toArray();
        $this->callback[$expression] = [...$existing, ...$pathItemArray];

        return $this;
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return $this->callback;
    }
}
