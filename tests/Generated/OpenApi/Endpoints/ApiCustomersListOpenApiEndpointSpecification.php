<?php declare(strict_types=1);

namespace Tests\Generated\OpenApi\Endpoints;

use Cline\OpenApi\Laravel\Scaffolding\AbstractGeneratedEndpointSpecification;
use Tests\Fixtures\Laravel\Controllers\ListCustomersController;
use Tests\Fixtures\Laravel\Requests\ListCustomersRequest;

final class ApiCustomersListOpenApiEndpointSpecification extends AbstractGeneratedEndpointSpecification
{
    protected function definition(): array
    {
        return [
            'route_name' => 'api_customers_list',
            'controller' => ListCustomersController::class,
            'controller_method' => null,
            'request_handler' => ListCustomersRequest::class,
            'operation_id' => 'api_customers_list',
            'summary' => 'List Customers',
            'description' => 'List Customers.',
            'tags' => [
                0 => 'Customers',
            ],
            'path_parameters' => [],
            'query_parameters' => [],
            'request_schema' => null,
            'request_body_required' => false,
            'request_content_type' => 'application/json',
            'success_status' => '200',
            'success_description' => 'Successful operation.',
        ];
    }
}
