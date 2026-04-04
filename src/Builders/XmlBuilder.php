<?php declare(strict_types=1);

namespace Cline\OpenApi\Builders;

final class XmlBuilder
{
    /** @var array<string, mixed> */
    private array $xml = [];

    public function name(string $name): self
    {
        $this->xml['name'] = $name;

        return $this;
    }

    public function namespace(string $namespace): self
    {
        $this->xml['namespace'] = $namespace;

        return $this;
    }

    public function prefix(string $prefix): self
    {
        $this->xml['prefix'] = $prefix;

        return $this;
    }

    public function attribute(bool $attribute = true): self
    {
        $this->xml['attribute'] = $attribute;

        return $this;
    }

    public function wrapped(bool $wrapped = true): self
    {
        $this->xml['wrapped'] = $wrapped;

        return $this;
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return $this->xml;
    }
}
