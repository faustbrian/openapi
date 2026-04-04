<?php declare(strict_types=1);

namespace Tests\Fixtures\Specifications;

use Cline\OpenApi\Builders\SchemaBuilder;
use Cline\OpenApi\Contracts\SchemaSpecificationInterface;

final class UserSchema implements SchemaSpecificationInterface
{
    public function name(): string
    {
        return 'User';
    }

    public function describe(SchemaBuilder $schema): SchemaBuilder
    {
        return $schema
            ->description('A platform user record.')
            ->object()
            ->required('id', 'name')
            ->property(
                'id',
                SchemaBuilder::make()
                    ->string()
                    ->description('Stable user identifier.')
                    ->example('usr_123'),
            )
            ->property(
                'name',
                SchemaBuilder::make()
                    ->string()
                    ->description('Display name.')
                    ->example('Jane Doe'),
            );
    }
}
