<?php declare(strict_types=1);

namespace Tests\Fixtures\Specifications;

use Cline\OpenApi\Builders\ApiVersionBuilder;
use Cline\OpenApi\Contracts\ApiVersionSpecificationInterface;

final class DuplicateOperationIdVersion implements ApiVersionSpecificationInterface
{
    public function describe(ApiVersionBuilder $version): ApiVersionBuilder
    {
        return $version
            ->title('Duplicate operations')
            ->version('1.0.0')
            ->endpoint(ListUsersEndpoint::class)
            ->endpoint(DuplicateListUsersEndpoint::class);
    }
}
