<?php declare(strict_types=1);

namespace Cline\OpenApi\Builders;

use function is_array;

final class LinkBuilder
{
    /** @var array<string, mixed> */
    private array $link = [];

    public function operationId(string $operationId): self
    {
        $this->link['operationId'] = $operationId;

        return $this;
    }

    public function operationRef(string $operationRef): self
    {
        $this->link['operationRef'] = $operationRef;

        return $this;
    }

    public function parameter(string $name, mixed $value): self
    {
        $parameters = $this->link['parameters'] ?? [];

        if (!is_array($parameters)) {
            $parameters = [];
        }

        $parameters[$name] = $value;
        $this->link['parameters'] = $parameters;

        return $this;
    }

    public function requestBody(mixed $requestBody): self
    {
        $this->link['requestBody'] = $requestBody;

        return $this;
    }

    public function description(string $description): self
    {
        $this->link['description'] = $description;

        return $this;
    }

    public function server(ServerBuilder $server): self
    {
        $this->link['server'] = $server->toArray();

        return $this;
    }

    public function extension(string $key, mixed $value): self
    {
        $this->link[$key] = $value;

        return $this;
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return $this->link;
    }
}
