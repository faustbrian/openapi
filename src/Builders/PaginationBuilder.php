<?php declare(strict_types=1);

namespace Cline\OpenApi\Builders;

use Cline\OpenApi\Enums\ParameterLocation;

/**
 * Fluent factory for common pagination parameters and schemas.
 */
final class PaginationBuilder
{
    public function pageNumberParameter(
        string $name = 'page[number]',
        string $description = 'Requested page number.',
        int $default = 1,
    ): ParameterBuilder {
        return new ParameterBuilder($name, ParameterLocation::Query)
            ->description($description)
            ->schema(
                SchemaBuilder::make()
                    ->integer()
                    ->minimum(1)
                    ->default($default),
            );
    }

    public function pageSizeParameter(
        string $name = 'page[size]',
        string $description = 'Requested page size.',
        int $default = 25,
        ?int $maximum = null,
    ): ParameterBuilder {
        $schema = SchemaBuilder::make()
            ->integer()
            ->minimum(1)
            ->default($default);

        if ($maximum !== null) {
            $schema->maximum($maximum);
        }

        return new ParameterBuilder($name, ParameterLocation::Query)
            ->description($description)
            ->schema($schema);
    }

    public function cursorParameter(
        string $name = 'page[cursor]',
        string $description = 'Opaque cursor for the next page.',
    ): ParameterBuilder {
        return new ParameterBuilder($name, ParameterLocation::Query)
            ->description($description)
            ->schema(SchemaBuilder::make()->string());
    }

    public function linksSchema(): SchemaBuilder
    {
        return SchemaBuilder::make()
            ->object()
            ->property('first', SchemaBuilder::make()->string()->format('uri')->nullable())
            ->property('prev', SchemaBuilder::make()->string()->format('uri')->nullable())
            ->property('next', SchemaBuilder::make()->string()->format('uri')->nullable())
            ->property('last', SchemaBuilder::make()->string()->format('uri')->nullable());
    }

    public function metaSchema(): SchemaBuilder
    {
        return SchemaBuilder::make()
            ->object()
            ->property('currentPage', SchemaBuilder::make()->integer()->minimum(1))
            ->property('perPage', SchemaBuilder::make()->integer()->minimum(1))
            ->property('total', SchemaBuilder::make()->integer()->minimum(0))
            ->property('totalPages', SchemaBuilder::make()->integer()->minimum(0));
    }
}
