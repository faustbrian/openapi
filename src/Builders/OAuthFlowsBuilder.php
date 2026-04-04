<?php declare(strict_types=1);

namespace Cline\OpenApi\Builders;

final class OAuthFlowsBuilder
{
    /** @var array<string, mixed> */
    private array $flows = [];

    public function implicit(OAuthFlowBuilder $flow): self
    {
        $this->flows['implicit'] = $flow->toArray();

        return $this;
    }

    public function password(OAuthFlowBuilder $flow): self
    {
        $this->flows['password'] = $flow->toArray();

        return $this;
    }

    public function clientCredentials(OAuthFlowBuilder $flow): self
    {
        $this->flows['clientCredentials'] = $flow->toArray();

        return $this;
    }

    public function authorizationCode(OAuthFlowBuilder $flow): self
    {
        $this->flows['authorizationCode'] = $flow->toArray();

        return $this;
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return $this->flows;
    }
}
