<?php declare(strict_types=1);

namespace Cline\OpenApi\Builders;

use Cline\OpenApi\Support\GeneratedComponents;
use Cline\OpenApi\Support\Reference;

use function sprintf;

/**
 * Fluent builder for reusable API resource/model schemas and their related derived components.
 *
 * A resource schema packages the primary public API shape for a model-like concept and optionally emits additional
 * reusable schema components derived from it, such as collections or JSON:API document wrappers. This keeps endpoint
 * specifications focused on references instead of repeating the same data contract structure inline.
 */
final class ResourceSchemaBuilder
{
    /** @var array<string, array<string, mixed>> */
    private array $schemas = [];

    public function __construct(
        private readonly string $name,
    ) {}

    /**
     * Define the primary schema component for this resource.
     */
    public function schema(SchemaBuilder|Reference $schema): self
    {
        $this->schemas[$this->name] = $this->normalize($schema);

        return $this;
    }

    /**
     * Define an additional related schema component.
     */
    public function component(string $name, SchemaBuilder|Reference $schema): self
    {
        $this->schemas[$name] = $this->normalize($schema);

        return $this;
    }

    /**
     * Define a reusable collection schema that is an array of the primary resource schema.
     */
    public function collection(?string $name = null): self
    {
        $componentName = $name ?? sprintf('%sCollection', $this->name);

        $this->schemas[$componentName] = SchemaBuilder::make()
            ->arrayOf(
                new Reference($this->name),
            )
            ->toArray();

        return $this;
    }

    /**
     * Define JSON:API resource and document wrappers around the primary resource schema.
     */
    public function jsonApi(
        string $resourceType,
        ?string $resourceName = null,
        ?string $documentName = null,
        ?string $collectionDocumentName = null,
    ): self {
        $resourceComponentName = $resourceName ?? sprintf('%sResource', $this->name);
        $documentComponentName = $documentName ?? sprintf('%sDocument', $this->name);
        $collectionComponentName = $collectionDocumentName ?? sprintf('%sCollectionDocument', $this->name);

        $this->schemas[$resourceComponentName] = SchemaBuilder::make()
            ->object()
            ->required('type', 'id', 'attributes')
            ->property(
                'type',
                SchemaBuilder::make()
                    ->string()
                    ->example($resourceType),
            )
            ->property(
                'id',
                SchemaBuilder::make()
                    ->string()
                    ->description('Resource identifier.'),
            )
            ->property('attributes', new Reference($this->name))
            ->toArray();

        $this->schemas[$documentComponentName] = SchemaBuilder::make()
            ->object()
            ->required('data', 'meta')
            ->property('data', new Reference($resourceComponentName))
            ->property('meta', SchemaBuilder::make()->object())
            ->toArray();

        $this->schemas[$collectionComponentName] = SchemaBuilder::make()
            ->object()
            ->required('data', 'meta')
            ->property(
                'data',
                SchemaBuilder::make()->arrayOf(
                    new Reference($resourceComponentName),
                ),
            )
            ->property('meta', SchemaBuilder::make()->object())
            ->toArray();

        return $this;
    }

    /**
     * Return the generated schema components for this resource specification.
     */
    public function generatedComponents(): GeneratedComponents
    {
        return new GeneratedComponents(
            schemas: $this->schemas,
        );
    }

    /**
     * @return array<string, mixed>
     */
    private function normalize(SchemaBuilder|Reference $schema): array
    {
        return $schema->toArray();
    }
}
