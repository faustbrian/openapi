<?php declare(strict_types=1);

namespace Cline\OpenApi\Builders;

use function is_array;

final class ServerBuilder
{
    /** @var array<string, mixed> */
    private array $server = [];

    public function url(string $url): self
    {
        $this->server['url'] = $url;

        return $this;
    }

    public function description(string $description): self
    {
        $this->server['description'] = $description;

        return $this;
    }

    public function variable(string $name, ServerVariableBuilder $variable): self
    {
        $variables = $this->server['variables'] ?? [];

        if (!is_array($variables)) {
            $variables = [];
        }

        $variables[$name] = $variable->toArray();
        $this->server['variables'] = $variables;

        return $this;
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return $this->server;
    }
}
