<?php declare(strict_types=1);

namespace Cline\OpenApi\Builders;

final class ExternalDocsBuilder
{
    /** @var array<string, mixed> */
    private array $externalDocs;

    public function __construct(string $description, string $url)
    {
        $this->externalDocs = ['url' => $url];

        if ($description === '') {
            return;
        }

        $this->externalDocs['description'] = $description;
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return $this->externalDocs;
    }
}
