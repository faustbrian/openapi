<?php declare(strict_types=1);

namespace Cline\OpenApi\Builders;

final class LicenseBuilder
{
    /** @var array<string, mixed> */
    private array $license = [];

    public function name(string $name): self
    {
        $this->license['name'] = $name;

        return $this;
    }

    public function identifier(string $identifier): self
    {
        $this->license['identifier'] = $identifier;

        return $this;
    }

    public function url(string $url): self
    {
        $this->license['url'] = $url;

        return $this;
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return $this->license;
    }
}
