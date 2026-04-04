<?php declare(strict_types=1);

namespace Tests\Fixtures\Laravel\Specifications;

use Cline\OpenApi\Builders\ApiVersionBuilder;
use Cline\OpenApi\Contracts\ApiVersionSpecificationInterface;

final class CustomersApiVersion implements ApiVersionSpecificationInterface
{
    public function describe(ApiVersionBuilder $version): ApiVersionBuilder
    {
        return $version
            ->title('Customers API')
            ->version('2026-04')
            ->endpoint(ListCustomersEndpoint::class);
    }
}
