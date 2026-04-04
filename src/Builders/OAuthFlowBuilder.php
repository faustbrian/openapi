<?php declare(strict_types=1);

namespace Cline\OpenApi\Builders;

use function is_array;

final class OAuthFlowBuilder
{
    /** @var array<string, mixed> */
    private array $flow = [];

    public function authorizationUrl(string $authorizationUrl): self
    {
        $this->flow['authorizationUrl'] = $authorizationUrl;

        return $this;
    }

    public function tokenUrl(string $tokenUrl): self
    {
        $this->flow['tokenUrl'] = $tokenUrl;

        return $this;
    }

    public function refreshUrl(string $refreshUrl): self
    {
        $this->flow['refreshUrl'] = $refreshUrl;

        return $this;
    }

    public function scope(string $name, string $description): self
    {
        $scopes = $this->flow['scopes'] ?? [];

        if (!is_array($scopes)) {
            $scopes = [];
        }

        $scopes[$name] = $description;
        $this->flow['scopes'] = $scopes;

        return $this;
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return $this->flow;
    }
}
