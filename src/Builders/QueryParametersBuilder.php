<?php declare(strict_types=1);

namespace Cline\OpenApi\Builders;

use Cline\OpenApi\Enums\ParameterLocation;
use Cline\OpenApi\Support\Reference;

use function implode;

/**
 * Fluent factory for common query parameter patterns.
 */
final class QueryParametersBuilder
{
    /**
     * Create an `include` query parameter for relationship expansion.
     *
     * @param list<string> $allowedRelationships
     */
    public function include(
        array $allowedRelationships = [],
        string $name = 'include',
        string $description = 'Comma-separated related resources to include.',
    ): ParameterBuilder {
        $parameter = new ParameterBuilder($name, ParameterLocation::Query);
        $parameter->description($description)
            ->schema(SchemaBuilder::make()->string());

        if ($allowedRelationships !== []) {
            $parameter->example(implode(',', $allowedRelationships));
        }

        return $parameter;
    }

    /**
     * Create a `sort` query parameter.
     *
     * @param list<string> $allowedFields
     */
    public function sort(
        array $allowedFields = [],
        string $name = 'sort',
        string $description = 'Comma-separated sort fields. Prefix with - for descending order.',
    ): ParameterBuilder {
        $parameter = new ParameterBuilder($name, ParameterLocation::Query);
        $parameter->description($description)
            ->schema(SchemaBuilder::make()->string());

        if ($allowedFields !== []) {
            $parameter->example(implode(',', $allowedFields));
        }

        return $parameter;
    }

    /**
     * Create a structured `filter` query parameter.
     */
    public function filter(
        SchemaBuilder|Reference|null $schema = null,
        string $name = 'filter',
        string $description = 'Structured filter payload.',
    ): ParameterBuilder {
        $schema ??= SchemaBuilder::make()
            ->object()
            ->additionalProperties(true);

        return new ParameterBuilder($name, ParameterLocation::Query)
            ->description($description)
            ->content(
                'application/json',
                new MediaTypeBuilder()->schema($schema),
            );
    }
}
