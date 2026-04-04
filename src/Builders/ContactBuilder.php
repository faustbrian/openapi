<?php declare(strict_types=1);

namespace Cline\OpenApi\Builders;

final class ContactBuilder
{
    /** @var array<string, mixed> */
    private array $contact = [];

    public function name(string $name): self
    {
        $this->contact['name'] = $name;

        return $this;
    }

    public function url(string $url): self
    {
        $this->contact['url'] = $url;

        return $this;
    }

    public function email(string $email): self
    {
        $this->contact['email'] = $email;

        return $this;
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return $this->contact;
    }
}
