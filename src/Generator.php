<?php declare(strict_types=1);

namespace Cline\OpenApi;

use Cline\OpenApi\Builders\ApiVersionBuilder;
use Cline\OpenApi\Builders\EndpointBuilder;
use Cline\OpenApi\Builders\ResourceSchemaBuilder;
use Cline\OpenApi\Builders\SchemaBuilder;
use Cline\OpenApi\Contracts\ApiVersionSpecificationInterface;
use Cline\OpenApi\Contracts\EndpointSpecificationInterface;
use Cline\OpenApi\Contracts\ResourceSchemaSpecificationInterface;
use Cline\OpenApi\Contracts\SchemaSpecificationInterface;
use Cline\OpenApi\Exceptions\DuplicateOperationIdException;
use Cline\OpenApi\Exceptions\UnresolvedReferenceException;

use function array_key_exists;
use function array_replace;
use function array_replace_recursive;
use function is_array;
use function is_string;
use function preg_match;

/**
 * Assembles a complete OpenAPI 3.1 document from a version specification.
 *
 * Orchestrates the full document generation pipeline: resolves and invokes the version specification, collects and
 * processes schema and endpoint specifications, merges generated components, applies document-level security,
 * deep-merges any extra fields, and validates that all `$ref` pointers resolve before returning the immutable {@see
 * Document}.
 *
 * ```php $document = (new Generator())->generate(CustomersApiV1::class); echo $document->toJson(); ```
 */
final class Generator
{
    /**
     * Generate a complete OpenAPI document from the given version specification.
     *
     * Accepts either a class-string (instantiated with no constructor arguments) or an already-constructed
     * specification instance.
     *
     * The generation pipeline: 1. Resolve and invoke the version specification to obtain the version builder. 2.
     * Resolve and describe all schema specifications into `components.schemas`. 3. Resolve and describe all endpoint
     * specifications into `paths`. 4. Propagate document-level security to endpoints that don't declare their own. 5.
     * Merge inline-generated schema components from endpoint response builders. 6. Deep-merge any extra fields declared
     * on the version builder. 7. Validate that all `$ref` pointers resolve to declared components.
     *
     * @param  ApiVersionSpecificationInterface|class-string<ApiVersionSpecificationInterface> $version
     *                                                                                                  Version specification instance or class-string to instantiate.
     * @throws DuplicateOperationIdException                                                   If two endpoints declare the same `operationId`.
     * @throws UnresolvedReferenceException                                                    If any `$ref` pointer cannot be resolved in the final document.
     * @return Document                                                                        The fully assembled, validated OpenAPI document.
     */
    public function generate(string|ApiVersionSpecificationInterface $version): Document
    {
        $versionSpecification = $this->resolveVersion($version);
        $versionBuilder = $versionSpecification->describe(
            new ApiVersionBuilder(),
        );

        $components = [
            'schemas' => [],
            'headers' => $versionBuilder->headers(),
            'securitySchemes' => $versionBuilder->securitySchemes(),
        ];

        foreach ($versionBuilder->schemas() as $schemaSpecification) {
            $schema = $this->resolveSchema($schemaSpecification);
            $components['schemas'][$schema->name()] = $schema->describe(SchemaBuilder::make())->toArray();
        }

        foreach ($versionBuilder->resources() as $resourceSpecification) {
            $resource = $this->resolveResource($resourceSpecification);
            $resourceBuilder = $resource->describe(
                new ResourceSchemaBuilder($resource->name()),
            );

            $components['schemas'] = array_replace(
                $components['schemas'],
                $resourceBuilder->generatedComponents()->schemas,
            );
        }

        /** @var array<string, mixed> $mergedComponents */
        $mergedComponents = array_replace_recursive($components, $versionBuilder->components());
        $components = $mergedComponents;

        $paths = [];
        $operationIds = [];

        foreach ($versionBuilder->endpoints() as $endpointSpecification) {
            $endpoint = $this->resolveEndpoint($endpointSpecification);
            $builder = $endpoint->describe(
                new EndpointBuilder(),
            );

            $operationId = $builder->toArray()['operationId'] ?? null;

            if (is_string($operationId) && array_key_exists($operationId, $operationIds)) {
                throw DuplicateOperationIdException::forOperationId($operationId);
            }

            if (is_string($operationId)) {
                $operationIds[$operationId] = true;
            }

            $operation = $builder->toArray();

            if ($versionBuilder->security() !== [] && !array_key_exists('security', $operation)) {
                $operation['security'] = $versionBuilder->security();
            }

            $paths[$builder->routePath()][$builder->methodName()] = $operation;
            $schemas = $components['schemas'];

            if (!is_array($schemas)) {
                $schemas = [];
            }

            /** @var array<string, mixed> $mergedSchemas */
            $mergedSchemas = array_replace(
                $schemas,
                $builder->generatedComponents()->schemas,
            );

            $components['schemas'] = $mergedSchemas;
        }

        $document = [
            'openapi' => '3.1.0',
            'info' => $versionBuilder->info(),
            'servers' => $versionBuilder->servers(),
            'paths' => $paths,
            'components' => $components,
        ];

        if ($versionBuilder->security() !== []) {
            $document['security'] = $versionBuilder->security();
        }

        /** @var array<string, mixed> $mergedDocument */
        $mergedDocument = array_replace_recursive($document, $versionBuilder->extra());
        $document = $mergedDocument;

        $this->assertReferencesResolved($document);

        return new Document($document);
    }

    /**
     * Resolve a version specification from a class-string or an existing instance.
     *
     * @param ApiVersionSpecificationInterface|class-string<ApiVersionSpecificationInterface> $version
     */
    private function resolveVersion(string|ApiVersionSpecificationInterface $version): ApiVersionSpecificationInterface
    {
        if ($version instanceof ApiVersionSpecificationInterface) {
            return $version;
        }

        return new $version();
    }

    /**
     * Resolve an endpoint specification from a class-string or an existing instance.
     *
     * @param class-string<EndpointSpecificationInterface>|EndpointSpecificationInterface $endpoint
     */
    private function resolveEndpoint(string|EndpointSpecificationInterface $endpoint): EndpointSpecificationInterface
    {
        if ($endpoint instanceof EndpointSpecificationInterface) {
            return $endpoint;
        }

        return new $endpoint();
    }

    /**
     * Resolve a schema specification from a class-string or an existing instance.
     *
     * @param class-string<SchemaSpecificationInterface>|SchemaSpecificationInterface $schema
     */
    private function resolveSchema(string|SchemaSpecificationInterface $schema): SchemaSpecificationInterface
    {
        if ($schema instanceof SchemaSpecificationInterface) {
            return $schema;
        }

        return new $schema();
    }

    /**
     * Resolve a resource schema specification from a class-string or an existing instance.
     *
     * @param class-string<ResourceSchemaSpecificationInterface>|ResourceSchemaSpecificationInterface $resource
     */
    private function resolveResource(
        string|ResourceSchemaSpecificationInterface $resource,
    ): ResourceSchemaSpecificationInterface {
        if ($resource instanceof ResourceSchemaSpecificationInterface) {
            return $resource;
        }

        return new $resource();
    }

    /**
     * Assert that every `$ref` pointer in the document resolves to a declared component.
     *
     * Collects all `$ref` values recursively and validates each against the `components` section. Only internal
     * `#/components/{type}/{name}` references are supported; external or relative references throw immediately.
     *
     * @param  array<string, mixed>         $document Fully assembled document array.
     * @throws UnresolvedReferenceException If any reference cannot be resolved.
     */
    private function assertReferencesResolved(array $document): void
    {
        $references = [];
        $this->collectReferences($document, $references);

        foreach ($references as $reference) {
            if (!preg_match('~^#/components/([^/]+)/([^/]+)$~', $reference, $matches)) {
                throw UnresolvedReferenceException::forReference($reference);
            }

            $componentType = $matches[1];
            $componentName = $matches[2];

            $components = $document['components'] ?? null;

            if (!is_array($components)) {
                throw UnresolvedReferenceException::forReference($reference);
            }

            $componentGroup = $components[$componentType] ?? null;

            if (!is_array($componentGroup) || !array_key_exists($componentName, $componentGroup)) {
                throw UnresolvedReferenceException::forReference($reference);
            }
        }
    }

    /**
     * Recursively collect all `$ref` string values from a document node.
     *
     * @param array<mixed>       $node       Current document node to traverse.
     * @param array<int, string> $references Accumulator populated with found `$ref` values.
     */
    private function collectReferences(array $node, array &$references): void
    {
        foreach ($node as $key => $value) {
            if ($key === '$ref' && is_string($value)) {
                $references[] = $value;

                continue;
            }

            if (!is_array($value)) {
                continue;
            }

            $this->collectReferences($value, $references);
        }
    }
}
