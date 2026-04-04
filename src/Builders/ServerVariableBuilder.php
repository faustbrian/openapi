<?php declare(strict_types=1);

namespace Cline\OpenApi\Builders;

final class ServerVariableBuilder
{
    /** @var array<string, mixed> */
    private array $variable = [];

    public function default(string $default): self
    {
        $this->variable['default'] = $default;

        return $this;
    }

    public function enum(string ...$values): self
    {
        $this->variable['enum'] = $values;

        return $this;
    }

    public function description(string $description): self
    {
        $this->variable['description'] = $description;

        return $this;
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return $this->variable;
    }
}
