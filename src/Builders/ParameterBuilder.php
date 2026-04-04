<?php declare(strict_types=1);

namespace Cline\OpenApi\Builders;

use Cline\OpenApi\Enums\ParameterLocation;
use Cline\OpenApi\Support\Reference;

use function array_replace_recursive;
use function is_array;
use function sprintf;

final class ParameterBuilder
{
    /** @var array<string, mixed> */
    private array $parameter;

    public function __construct(string $name, ParameterLocation $location)
    {
        $this->parameter = [
            'name' => $name,
            'in' => $location->value,
            'required' => $location === ParameterLocation::Path,
        ];
    }

    public function description(string $description): self
    {
        $this->parameter['description'] = $description;

        return $this;
    }

    public function required(bool $required = true): self
    {
        $this->parameter['required'] = $required;

        return $this;
    }

    public function deprecated(bool $deprecated = true): self
    {
        $this->parameter['deprecated'] = $deprecated;

        return $this;
    }

    public function allowEmptyValue(bool $allowEmptyValue = true): self
    {
        $this->parameter['allowEmptyValue'] = $allowEmptyValue;

        return $this;
    }

    public function allowReserved(bool $allowReserved = true): self
    {
        $this->parameter['allowReserved'] = $allowReserved;

        return $this;
    }

    public function style(string $style): self
    {
        $this->parameter['style'] = $style;

        return $this;
    }

    public function explode(bool $explode = true): self
    {
        $this->parameter['explode'] = $explode;

        return $this;
    }

    public function schema(SchemaBuilder|Reference $schema): self
    {
        $this->parameter['schema'] = $schema->toArray();

        return $this;
    }

    public function example(mixed $value): self
    {
        $this->parameter['example'] = $value;

        return $this;
    }

    public function exampleReference(string $name, string $referenceName): self
    {
        $examples = $this->parameter['examples'] ?? [];

        if (!is_array($examples)) {
            $examples = [];
        }

        $examples[$name] = ['$ref' => sprintf('#/components/examples/%s', $referenceName)];
        $this->parameter['examples'] = $examples;

        return $this;
    }

    public function content(string $contentType, MediaTypeBuilder $mediaType): self
    {
        $content = $this->parameter['content'] ?? [];

        if (!is_array($content)) {
            $content = [];
        }

        $content[$contentType] = $mediaType->toArray();
        $this->parameter['content'] = $content;

        return $this;
    }

    /**
     * @param array<string, mixed> $fragment
     */
    public function merge(array $fragment): self
    {
        /** @var array<string, mixed> $merged */
        $merged = array_replace_recursive($this->parameter, $fragment);
        $this->parameter = $merged;

        return $this;
    }

    public function extension(string $key, mixed $value): self
    {
        $this->parameter[$key] = $value;

        return $this;
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return $this->parameter;
    }
}
