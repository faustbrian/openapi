<?php declare(strict_types=1);

namespace Tests\Generated\OpenApi\Endpoints;

use Cline\OpenApi\Laravel\Scaffolding\AbstractGeneratedEndpointSpecification;
use Tests\Fixtures\Laravel\Controllers\CreateCustomerController;
use Tests\Fixtures\Laravel\Requests\CreateCustomerRequest;

final class ApiCustomersCreateOpenApiEndpointSpecification extends AbstractGeneratedEndpointSpecification
{
    protected function definition(): array
    {
        return [
            'route_name' => 'api_customers_create',
            'controller' => CreateCustomerController::class,
            'controller_method' => null,
            'request_handler' => CreateCustomerRequest::class,
            'operation_id' => 'api_customers_create',
            'summary' => 'Create Customers',
            'description' => 'Create Customers.',
            'tags' => [
                0 => 'Customers',
            ],
            'path_parameters' => [],
            'query_parameters' => [],
            'request_schema' => 'CreateCustomerRequestBody',
            'request_body_required' => true,
            'request_content_type' => 'application/json',
            'success_status' => '201',
            'success_description' => 'Resource created successfully.',
        ];
    }
}
