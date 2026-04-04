<?php declare(strict_types=1);

namespace Cline\OpenApi\Builders;

final class TagBuilder
{
    /** @var array<string, mixed> */
    private array $tag;

    public function __construct(string $name)
    {
        $this->tag = ['name' => $name];
    }

    public function description(string $description): self
    {
        $this->tag['description'] = $description;

        return $this;
    }

    public function externalDocs(ExternalDocsBuilder $externalDocs): self
    {
        $this->tag['externalDocs'] = $externalDocs->toArray();

        return $this;
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return $this->tag;
    }
}
