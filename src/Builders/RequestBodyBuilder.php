<?php declare(strict_types=1);

namespace Cline\OpenApi\Builders;

use Cline\OpenApi\Support\Reference;

use function array_replace_recursive;
use function is_array;

final class RequestBodyBuilder
{
    /** @var array<string, mixed> */
    private array $requestBody = [];

    public function description(string $description): self
    {
        $this->requestBody['description'] = $description;

        return $this;
    }

    public function content(string $contentType, MediaTypeBuilder $mediaType): self
    {
        $contentMap = $this->requestBody['content'] ?? [];

        if (!is_array($contentMap)) {
            $contentMap = [];
        }

        $contentMap[$contentType] = $mediaType->toArray();
        $this->requestBody['content'] = $contentMap;

        return $this;
    }

    public function required(bool $required = true): self
    {
        $this->requestBody['required'] = $required;

        return $this;
    }

    /**
     * @param array<string, mixed> $fragment
     */
    public function merge(array $fragment): self
    {
        /** @var array<string, mixed> $merged */
        $merged = array_replace_recursive($this->requestBody, $fragment);
        $this->requestBody = $merged;

        return $this;
    }

    public function extension(string $key, mixed $value): self
    {
        $this->requestBody[$key] = $value;

        return $this;
    }

    /**
     * @param array<string, mixed> $examples
     */
    public function jsonContent(
        SchemaBuilder|Reference $schema,
        string $contentType = 'application/json',
        array $examples = [],
    ): self {
        $content = [
            'schema' => $schema->toArray(),
        ];

        if ($examples !== []) {
            $content['examples'] = [];

            foreach ($examples as $name => $example) {
                $content['examples'][$name] = ['value' => $example];
            }
        }

        $contentMap = $this->requestBody['content'] ?? [];

        if (!is_array($contentMap)) {
            $contentMap = [];
        }

        $contentMap[$contentType] = $content;
        $this->requestBody['content'] = $contentMap;

        return $this;
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return $this->requestBody;
    }
}
