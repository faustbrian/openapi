<?php declare(strict_types=1);

namespace Cline\OpenApi\Builders;

use function is_array;

final class EncodingBuilder
{
    /** @var array<string, mixed> */
    private array $encoding = [];

    public function contentType(string $contentType): self
    {
        $this->encoding['contentType'] = $contentType;

        return $this;
    }

    public function header(string $name, HeaderBuilder $header): self
    {
        $headers = $this->encoding['headers'] ?? [];

        if (!is_array($headers)) {
            $headers = [];
        }

        $headers[$name] = $header->toArray();
        $this->encoding['headers'] = $headers;

        return $this;
    }

    public function style(string $style): self
    {
        $this->encoding['style'] = $style;

        return $this;
    }

    public function explode(bool $explode = true): self
    {
        $this->encoding['explode'] = $explode;

        return $this;
    }

    public function allowReserved(bool $allowReserved = true): self
    {
        $this->encoding['allowReserved'] = $allowReserved;

        return $this;
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return $this->encoding;
    }
}
