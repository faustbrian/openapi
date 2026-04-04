<?php declare(strict_types=1);

namespace Cline\OpenApi\Contracts;

use Cline\OpenApi\Builders\SchemaBuilder;

interface SchemaSpecificationInterface
{
    public function name(): string;

    public function describe(SchemaBuilder $schema): SchemaBuilder;
}
