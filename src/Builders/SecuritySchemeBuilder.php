<?php declare(strict_types=1);

namespace Cline\OpenApi\Builders;

use Cline\OpenApi\Enums\SecuritySchemeType;

final class SecuritySchemeBuilder
{
    /** @var array<string, mixed> */
    private array $definition;

    public function __construct(SecuritySchemeType $type)
    {
        $this->definition = ['type' => $type->value];
    }

    public function scheme(string $scheme): self
    {
        $this->definition['scheme'] = $scheme;

        return $this;
    }

    public function description(string $description): self
    {
        $this->definition['description'] = $description;

        return $this;
    }

    public function name(string $name): self
    {
        $this->definition['name'] = $name;

        return $this;
    }

    public function in(string $location): self
    {
        $this->definition['in'] = $location;

        return $this;
    }

    public function bearerFormat(string $bearerFormat): self
    {
        $this->definition['bearerFormat'] = $bearerFormat;

        return $this;
    }

    public function openIdConnectUrl(string $openIdConnectUrl): self
    {
        $this->definition['openIdConnectUrl'] = $openIdConnectUrl;

        return $this;
    }

    public function flows(OAuthFlowsBuilder $flows): self
    {
        $this->definition['flows'] = $flows->toArray();

        return $this;
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return $this->definition;
    }
}
