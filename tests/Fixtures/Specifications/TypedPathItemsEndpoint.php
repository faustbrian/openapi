<?php declare(strict_types=1);

namespace Tests\Fixtures\Specifications;

use Cline\OpenApi\Builders\EndpointBuilder;
use Cline\OpenApi\Contracts\EndpointSpecificationInterface;
use Cline\OpenApi\Enums\ParameterLocation;
use Cline\OpenApi\OpenApi;

final class TypedPathItemsEndpoint implements EndpointSpecificationInterface
{
    public function describe(EndpointBuilder $endpoint): EndpointBuilder
    {
        return $endpoint
            ->operationId('showTypedPathItem')
            ->method('GET')
            ->path('/typed-path-items/{user}')
            ->parameterObject(
                OpenApi::parameter('user', ParameterLocation::Path)
                    ->description('Typed path item identifier.')
                    ->schema(OpenApi::schema()->string()),
            )
            ->callback(
                'userChanged',
                OpenApi::callback()->pathItem(
                    '{$request.query.callbackUrl}',
                    OpenApi::pathItem()
                        ->summary('User changed callback target')
                        ->description('Receives user state change events.')
                        ->parameterObject(
                            OpenApi::parameter('delivery', ParameterLocation::Query)
                                ->description('Delivery mode.')
                                ->schema(OpenApi::schema()->string()->enum('full')),
                        )
                        ->operation(
                            'POST',
                            OpenApi::operation()
                                ->operationId('deliverTypedPathItemEvent')
                                ->requestBody(
                                    OpenApi::requestBody()
                                        ->required()
                                        ->content(
                                            'application/json',
                                            OpenApi::mediaType()->schema(OpenApi::ref('TypedPathPayload')),
                                        ),
                                )
                                ->response('202', OpenApi::response('accepted')),
                        ),
                ),
            )
            ->response(
                '200',
                OpenApi::response('Typed path item response')
                    ->content(
                        'application/json',
                        OpenApi::mediaType()->schema(OpenApi::ref('TypedPathPayload')),
                    ),
            );
    }
}
