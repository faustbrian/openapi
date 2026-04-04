<?php declare(strict_types=1);

namespace Cline\OpenApi\Builders;

use function array_replace_recursive;
use function is_array;
use function sprintf;

final class HeaderBuilder
{
    private bool $required = false;

    /** @var array<string, mixed> */
    private array $definition = [];

    public function __construct(
        private readonly SchemaBuilder $schema,
    ) {}

    public function required(bool $required = true): self
    {
        $this->required = $required;

        return $this;
    }

    public function description(string $description): self
    {
        $this->definition['description'] = $description;

        return $this;
    }

    public function deprecated(bool $deprecated = true): self
    {
        $this->definition['deprecated'] = $deprecated;

        return $this;
    }

    public function example(mixed $value): self
    {
        $this->definition['example'] = $value;

        return $this;
    }

    public function exampleReference(string $name, string $referenceName): self
    {
        $examples = $this->definition['examples'] ?? [];

        if (!is_array($examples)) {
            $examples = [];
        }

        $examples[$name] = ['$ref' => sprintf('#/components/examples/%s', $referenceName)];
        $this->definition['examples'] = $examples;

        return $this;
    }

    /**
     * @param array<string, mixed> $fragment
     */
    public function merge(array $fragment): self
    {
        /** @var array<string, mixed> $merged */
        $merged = array_replace_recursive($this->definition, $fragment);
        $this->definition = $merged;

        return $this;
    }

    public function extension(string $key, mixed $value): self
    {
        $this->definition[$key] = $value;

        return $this;
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            ...$this->definition,
            'required' => $this->required,
            'schema' => $this->schema->toArray(),
        ];
    }
}
