<?php declare(strict_types=1);

namespace Cline\OpenApi\Builders;

use function array_replace_recursive;

final class InfoBuilder
{
    /** @var array<string, mixed> */
    private array $info = [];

    public function title(string $title): self
    {
        $this->info['title'] = $title;

        return $this;
    }

    public function version(string $version): self
    {
        $this->info['version'] = $version;

        return $this;
    }

    public function summary(string $summary): self
    {
        $this->info['summary'] = $summary;

        return $this;
    }

    public function description(string $description): self
    {
        $this->info['description'] = $description;

        return $this;
    }

    public function termsOfService(string $termsOfService): self
    {
        $this->info['termsOfService'] = $termsOfService;

        return $this;
    }

    public function contact(ContactBuilder $contact): self
    {
        $this->info['contact'] = $contact->toArray();

        return $this;
    }

    public function license(LicenseBuilder $license): self
    {
        $this->info['license'] = $license->toArray();

        return $this;
    }

    public function extension(string $key, mixed $value): self
    {
        $this->info[$key] = $value;

        return $this;
    }

    /**
     * @param array<string, mixed> $fragment
     */
    public function merge(array $fragment): self
    {
        /** @var array<string, mixed> $merged */
        $merged = array_replace_recursive($this->info, $fragment);
        $this->info = $merged;

        return $this;
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return $this->info;
    }
}
