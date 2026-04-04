<?php declare(strict_types=1);

namespace Cline\OpenApi\Builders;

use function is_array;
use function mb_strtolower;
use function sprintf;

final class PathItemBuilder
{
    /** @var array<string, mixed> */
    private array $pathItem = [];

    public function reference(string $reference): self
    {
        $this->pathItem['$ref'] = $reference;

        return $this;
    }

    public function summary(string $summary): self
    {
        $this->pathItem['summary'] = $summary;

        return $this;
    }

    public function description(string $description): self
    {
        $this->pathItem['description'] = $description;

        return $this;
    }

    public function operation(string $method, OperationBuilder $operation): self
    {
        $this->pathItem[mb_strtolower($method)] = $operation->toArray();

        return $this;
    }

    public function parameterObject(ParameterBuilder $parameter): self
    {
        $parameters = $this->pathItem['parameters'] ?? [];

        if (!is_array($parameters)) {
            $parameters = [];
        }

        $parameters[] = $parameter->toArray();
        $this->pathItem['parameters'] = $parameters;

        return $this;
    }

    public function parameterReference(string $name): self
    {
        $parameters = $this->pathItem['parameters'] ?? [];

        if (!is_array($parameters)) {
            $parameters = [];
        }

        $parameters[] = ['$ref' => sprintf('#/components/parameters/%s', $name)];
        $this->pathItem['parameters'] = $parameters;

        return $this;
    }

    public function serverObject(ServerBuilder $server): self
    {
        $servers = $this->pathItem['servers'] ?? [];

        if (!is_array($servers)) {
            $servers = [];
        }

        $servers[] = $server->toArray();
        $this->pathItem['servers'] = $servers;

        return $this;
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return $this->pathItem;
    }
}
