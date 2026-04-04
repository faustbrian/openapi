<?php declare(strict_types=1);

namespace Tests\Fixtures\Specifications;

use Cline\OpenApi\Builders\ApiVersionBuilder;
use Cline\OpenApi\Contracts\ApiVersionSpecificationInterface;

final class ResourceSchemaVersion implements ApiVersionSpecificationInterface
{
    public function describe(ApiVersionBuilder $version): ApiVersionBuilder
    {
        return $version
            ->title('Resource Schema API')
            ->version('1.0.0')
            ->resource(CustomerResourceSchema::class)
            ->endpoint(ResourceSchemaEndpoint::class);
    }
}
