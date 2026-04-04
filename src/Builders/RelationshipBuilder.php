<?php declare(strict_types=1);

namespace Cline\OpenApi\Builders;

use Cline\OpenApi\Support\Reference;

/**
 * Fluent factory for common relationship and resource linkage schemas.
 */
final class RelationshipBuilder
{
    public function resourceIdentifier(?string $resourceType = null): SchemaBuilder
    {
        return SchemaBuilder::make()
            ->object()
            ->required('type', 'id')
            ->property(
                'type',
                $resourceType === null
                    ? SchemaBuilder::make()->string()
                    : SchemaBuilder::make()->string()->const($resourceType),
            )
            ->property('id', SchemaBuilder::make()->string());
    }

    public function toOne(SchemaBuilder|Reference $identifier, bool $nullable = false): SchemaBuilder
    {
        $data = $nullable
            ? SchemaBuilder::make()->oneOf($identifier, SchemaBuilder::make()->null())
            : SchemaBuilder::make()->merge($identifier->toArray());

        return SchemaBuilder::make()
            ->object()
            ->required('data')
            ->property('data', $data);
    }

    public function toMany(SchemaBuilder|Reference $identifier): SchemaBuilder
    {
        return SchemaBuilder::make()
            ->object()
            ->required('data')
            ->property(
                'data',
                SchemaBuilder::make()->arrayOf($identifier),
            );
    }

    public function linksSchema(): SchemaBuilder
    {
        return SchemaBuilder::make()
            ->object()
            ->property('self', SchemaBuilder::make()->string()->format('uri'))
            ->property('related', SchemaBuilder::make()->string()->format('uri'));
    }
}
