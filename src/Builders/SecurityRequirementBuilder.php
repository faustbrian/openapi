<?php declare(strict_types=1);

namespace Cline\OpenApi\Builders;

final class SecurityRequirementBuilder
{
    /** @var array<string, list<string>> */
    private array $requirement = [];

    /**
     * @param list<string> $scopes
     */
    public function __construct(string $name, array $scopes = [])
    {
        $this->requirement[$name] = $scopes;
    }

    /**
     * @return array<string, list<string>>
     */
    public function toArray(): array
    {
        return $this->requirement;
    }
}
