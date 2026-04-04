<?php declare(strict_types=1);

namespace Cline\OpenApi\JsonApi;

use Cline\OpenApi\Builders\ResponseBuilder;
use Cline\OpenApi\Builders\SchemaBuilder;
use Cline\OpenApi\Support\GeneratedComponents;
use Cline\OpenApi\Support\Reference;

use function sprintf;

final class JsonApiBuilder
{
    /**
     * @param array<string, mixed> $examples
     */
    public function collectionResponse(
        string $name,
        string $resourceType,
        SchemaBuilder|Reference $resourceSchema,
        string $description,
        array $examples = [],
    ): ResponseBuilder {
        $resourceComponentName = sprintf('JsonApiResource_%s', $resourceType);

        $resourceObject = SchemaBuilder::make()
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
            ->property(
                'attributes',
                $resourceSchema,
            );

        $documentSchema = SchemaBuilder::make()
            ->object()
            ->required('data', 'meta')
            ->property(
                'data',
                SchemaBuilder::make()->arrayOf(
                    new Reference($resourceComponentName),
                ),
            )
            ->property(
                'meta',
                SchemaBuilder::make()->object(),
            );

        return new ResponseBuilder($description)
            ->withGeneratedComponents(
                new GeneratedComponents([
                    $resourceComponentName => $resourceObject->toArray(),
                    $name => $documentSchema->toArray(),
                ]),
            )
            ->jsonContent(
                schema: new Reference($name),
                contentType: 'application/vnd.api+json',
                examples: $examples,
            );
    }
}
