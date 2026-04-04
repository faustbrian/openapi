<?php declare(strict_types=1);

namespace Cline\OpenApi\Builders;

final class ExampleBuilder
{
    /** @var array<string, mixed> */
    private array $example = [];

    public function summary(string $summary): self
    {
        $this->example['summary'] = $summary;

        return $this;
    }

    public function description(string $description): self
    {
        $this->example['description'] = $description;

        return $this;
    }

    public function value(mixed $value): self
    {
        $this->example['value'] = $value;

        return $this;
    }

    public function externalValue(string $externalValue): self
    {
        $this->example['externalValue'] = $externalValue;

        return $this;
    }

    public function extension(string $key, mixed $value): self
    {
        $this->example[$key] = $value;

        return $this;
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return $this->example;
    }
}
