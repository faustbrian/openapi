<?php declare(strict_types=1);

namespace Cline\OpenApi\JsonApi;

use Cline\OpenApi\Builders\ResponseBuilder;
use Cline\OpenApi\Builders\SchemaBuilder;
use Cline\OpenApi\Support\GeneratedComponents;
use Cline\OpenApi\Support\Reference;

use function sprintf;

/**
 * Factory for standard JSON:API 1.0 response structures.
 *
 * Produces pre-built {@see ResponseBuilder} instances that conform to the JSON:API specification's document structure,
 * including the required `data`, `meta`, `type`, `id`, and `attributes` fields. Generated resource object schemas are
 * registered as components via {@see GeneratedComponents} so the parent endpoint can surface them under
 * `components.schemas`.
 *
 * The `application/vnd.api+json` content type is set automatically on all responses produced by this builder.
 *
 * @see https://jsonapi.org/format/
 */
final class JsonApiBuilder
{
    /**
     * Build a JSON:API collection response with a generated resource object schema.
     *
     * Produces two component schemas: - `JsonApiResource_{$resourceType}`: the individual resource object wrapping
     *   `$resourceSchema` in the `attributes` property.
     * - `$name`: the collection document containing a `data` array of resource objects
     *   and a `meta` object.
     *
     * Both schemas are registered via {@see GeneratedComponents} and surfaced to the parent endpoint builder for
     * inclusion under `components.schemas`.
     *
     * @param  string                  $name           Component name for the collection document schema.
     * @param  string                  $resourceType   JSON:API resource type string (e.g. `'customers'`).
     * @param  Reference|SchemaBuilder $resourceSchema Schema or reference describing the `attributes` object.
     * @param  string                  $description    Description for the response object.
     * @param  array<string, mixed>    $examples       Named inline example values for the response body.
     * @return ResponseBuilder         Configured response builder with generated components attached.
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
