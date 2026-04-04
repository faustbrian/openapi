<?php declare(strict_types=1);

namespace Cline\OpenApi\Laravel;

use Cline\OpenApi\Builders\ApiVersionBuilder;
use Cline\OpenApi\Builders\EndpointBuilder;
use Cline\OpenApi\Builders\SchemaBuilder;
use Cline\OpenApi\Contracts\ApiVersionSpecificationInterface;
use Cline\OpenApi\Contracts\EndpointSpecificationInterface;
use Cline\OpenApi\Contracts\SchemaSpecificationInterface;
use Cline\OpenApi\Document;
use Cline\OpenApi\Exceptions\DuplicateOperationIdException;
use Cline\OpenApi\Exceptions\UnresolvedReferenceException;
use Cline\OpenApi\Laravel\Routing\ResolvedRoute;
use Cline\OpenApi\Laravel\Routing\RouteBindingResolver;

use function array_key_exists;
use function array_replace;
use function array_replace_recursive;
use function is_array;
use function is_string;
use function mb_strtolower;
use function preg_match;

/**
 * Laravel-aware OpenAPI document generator.
 *
 * Extends the core generation pipeline with Laravel route binding validation.
 * For each endpoint that declares `x-route-name`, `x-controller`, or related
 * vendor extensions, the resolved {@see RouteBindingResolver} cross-references
 * the application route table to verify the declaration matches the actual route.
 * When route binding succeeds the path and method are sourced from the resolved
 * route rather than the builder's values, ensuring the generated document always
 * reflects the live route configuration.
 *
 * @psalm-immutable
 */
final readonly class OpenApiGenerator
{
    /**
     * Create the generator with the route binding resolver.
     *
     * @param RouteBindingResolver $routeBindingResolver Resolver that validates endpoint declarations
     *                                                    against the application route table.
     */
    public function __construct(
        private RouteBindingResolver $routeBindingResolver,
    ) {}

    /**
     * Generate a complete, validated OpenAPI document for the given version specification.
     *
     * Accepts either a class-string or an already-constructed specification instance.
     * Route binding is validated for every endpoint that declares vendor extensions;
     * endpoints without vendor extensions use the builder's path and method directly.
     *
     * @param ApiVersionSpecificationInterface|class-string<ApiVersionSpecificationInterface> $version
     * @return Document
     * @throws \Cline\OpenApi\Exceptions\DuplicateOperationIdException If two endpoints share an `operationId`.
     * @throws \Cline\OpenApi\Exceptions\UnresolvedReferenceException  If any `$ref` cannot be resolved.
     * @throws \Cline\OpenApi\Laravel\Exceptions\RouteBindingException  If a route binding declaration is invalid.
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
            $operation = $builder->toArray();
            $resolvedRoute = $this->routeBindingResolver->resolve($operation);
            $requestHandler = is_string($operation['x-request-handler'] ?? null)
                ? $operation['x-request-handler']
                : null;

            if ($resolvedRoute instanceof ResolvedRoute) {
                $this->routeBindingResolver->validateRequestHandler($resolvedRoute, $requestHandler);
            }

            $operationId = $operation['operationId'] ?? null;

            if (is_string($operationId) && array_key_exists($operationId, $operationIds)) {
                throw DuplicateOperationIdException::forOperationId($operationId);
            }

            if (is_string($operationId)) {
                $operationIds[$operationId] = true;
            }

            if ($versionBuilder->security() !== [] && !array_key_exists('security', $operation)) {
                $operation['security'] = $versionBuilder->security();
            }

            $routePath = $resolvedRoute instanceof ResolvedRoute
                ? $resolvedRoute->path
                : $builder->routePath();
            $methodName = $resolvedRoute instanceof ResolvedRoute
                ? mb_strtolower($resolvedRoute->method)
                : $builder->methodName();

            $paths[$routePath][$methodName] = $operation;

            $schemas = $components['schemas'];

            if (!is_array($schemas)) {
                $schemas = [];
            }

            /** @var array<string, mixed> $mergedSchemas */
            $mergedSchemas = array_replace($schemas, $builder->generatedComponents()->schemas);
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
     * @return ApiVersionSpecificationInterface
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
     * @return EndpointSpecificationInterface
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
     * @return SchemaSpecificationInterface
     */
    private function resolveSchema(string|SchemaSpecificationInterface $schema): SchemaSpecificationInterface
    {
        if ($schema instanceof SchemaSpecificationInterface) {
            return $schema;
        }

        return new $schema();
    }

    /**
     * Assert that every `$ref` pointer in the document resolves to a declared component.
     *
     * @param array<string, mixed> $document Fully assembled document array.
     * @throws \Cline\OpenApi\Exceptions\UnresolvedReferenceException If any reference cannot be resolved.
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
