<?php declare(strict_types=1);

namespace Cline\OpenApi\Builders;

use Cline\OpenApi\Support\GeneratedComponents;
use Cline\OpenApi\Support\GeneratesComponentsInterface;
use Cline\OpenApi\Support\Reference;

use function array_replace_recursive;
use function is_array;
use function sprintf;

final class ResponseBuilder implements GeneratesComponentsInterface
{
    /** @var array<string, mixed> */
    private array $response;

    private GeneratedComponents $components;

    public function __construct(string $description)
    {
        $this->response = ['description' => $description];
        $this->components = new GeneratedComponents();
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

        $contentMap = $this->response['content'] ?? [];

        if (!is_array($contentMap)) {
            $contentMap = [];
        }

        $contentMap[$contentType] = $content;
        $this->response['content'] = $contentMap;

        return $this;
    }

    public function content(string $contentType, MediaTypeBuilder $mediaType): self
    {
        $contentMap = $this->response['content'] ?? [];

        if (!is_array($contentMap)) {
            $contentMap = [];
        }

        $contentMap[$contentType] = $mediaType->toArray();
        $this->response['content'] = $contentMap;

        return $this;
    }

    public function description(string $description): self
    {
        $this->response['description'] = $description;

        return $this;
    }

    public function header(string $name, HeaderBuilder|Reference $header): self
    {
        $headers = $this->response['headers'] ?? [];

        if (!is_array($headers)) {
            $headers = [];
        }

        $headers[$name] = $header->toArray();
        $this->response['headers'] = $headers;

        return $this;
    }

    public function link(string $name, LinkBuilder $link): self
    {
        $links = $this->response['links'] ?? [];

        if (!is_array($links)) {
            $links = [];
        }

        $links[$name] = $link->toArray();
        $this->response['links'] = $links;

        return $this;
    }

    public function withGeneratedComponents(GeneratedComponents $components): self
    {
        $this->components = $this->components->merge($components);

        return $this;
    }

    /**
     * @param array<string, mixed> $fragment
     */
    public function merge(array $fragment): self
    {
        /** @var array<string, mixed> $merged */
        $merged = array_replace_recursive($this->response, $fragment);
        $this->response = $merged;

        return $this;
    }

    public function linkReference(string $name, string $referenceName): self
    {
        $links = $this->response['links'] ?? [];

        if (!is_array($links)) {
            $links = [];
        }

        $links[$name] = ['$ref' => sprintf('#/components/links/%s', $referenceName)];
        $this->response['links'] = $links;

        return $this;
    }

    public function extension(string $key, mixed $value): self
    {
        $this->response[$key] = $value;

        return $this;
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return $this->response;
    }

    public function generatedComponents(): GeneratedComponents
    {
        return $this->components;
    }
}
