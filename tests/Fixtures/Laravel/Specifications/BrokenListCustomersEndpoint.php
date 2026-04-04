<?php declare(strict_types=1);

namespace Tests\Fixtures\Laravel\Specifications;

use Cline\OpenApi\Builders\EndpointBuilder;
use Cline\OpenApi\Contracts\EndpointSpecificationInterface;
use Cline\OpenApi\OpenApi;
use Tests\Fixtures\Laravel\Controllers\ListCustomersController;
use Tests\Fixtures\Laravel\Requests\WrongCustomersRequest;

final class BrokenListCustomersEndpoint implements EndpointSpecificationInterface
{
    public function describe(EndpointBuilder $endpoint): EndpointBuilder
    {
        return $endpoint
            ->routeName('api_customers_list')
            ->controller(ListCustomersController::class)
            ->requestHandler(WrongCustomersRequest::class)
            ->operationId('listCustomersBroken')
            ->summary('List customers')
            ->response('200', OpenApi::response('Customer collection'));
    }
}
