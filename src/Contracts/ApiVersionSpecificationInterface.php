<?php declare(strict_types=1);

namespace Cline\OpenApi\Contracts;

use Cline\OpenApi\Builders\ApiVersionBuilder;

interface ApiVersionSpecificationInterface
{
    public function describe(ApiVersionBuilder $version): ApiVersionBuilder;
}
