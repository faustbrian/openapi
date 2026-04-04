<?php declare(strict_types=1);

namespace Tests\Fixtures\Specifications;

use Cline\OpenApi\Builders\ResourceSchemaBuilder;
use Cline\OpenApi\Builders\SchemaBuilder;
use Cline\OpenApi\Contracts\ResourceSchemaSpecificationInterface;
use Cline\OpenApi\OpenApi;

final class CustomerResourceSchema implements ResourceSchemaSpecificationInterface
{
    public function name(): string
    {
        return 'Customer';
    }

    public function describe(ResourceSchemaBuilder $resource): ResourceSchemaBuilder
    {
        return $resource
            ->schema(
                OpenApi::schema()
                    ->object()
                    ->required('id', 'name', 'email')
                    ->property('id', SchemaBuilder::make()->string()->example('cus_123'))
                    ->property('name', SchemaBuilder::make()->string()->example('Jane Doe'))
                    ->property('email', SchemaBuilder::make()->string()->format('email')),
            )
            ->collection()
            ->jsonApi('customers');
    }
}
