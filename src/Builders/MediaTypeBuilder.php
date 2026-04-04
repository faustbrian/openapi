<?php declare(strict_types=1);

namespace Cline\OpenApi\Builders;

use Cline\OpenApi\Support\Reference;

use function is_array;
use function sprintf;

final class MediaTypeBuilder
{
    /** @var array<string, mixed> */
    private array $mediaType = [];

    public function schema(SchemaBuilder|Reference $schema): self
    {
        $this->mediaType['schema'] = $schema->toArray();

        return $this;
    }

    public function example(mixed $value): self
    {
        $this->mediaType['example'] = $value;

        return $this;
    }

    public function exampleReference(string $name, string $referenceName): self
    {
        $examples = $this->mediaType['examples'] ?? [];

        if (!is_array($examples)) {
            $examples = [];
        }

        $examples[$name] = ['$ref' => sprintf('#/components/examples/%s', $referenceName)];
        $this->mediaType['examples'] = $examples;

        return $this;
    }

    public function encoding(string $property, EncodingBuilder $encoding): self
    {
        $encodings = $this->mediaType['encoding'] ?? [];

        if (!is_array($encodings)) {
            $encodings = [];
        }

        $encodings[$property] = $encoding->toArray();
        $this->mediaType['encoding'] = $encodings;

        return $this;
    }

    public function extension(string $key, mixed $value): self
    {
        $this->mediaType[$key] = $value;

        return $this;
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return $this->mediaType;
    }
}
