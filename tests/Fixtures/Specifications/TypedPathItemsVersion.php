<?php declare(strict_types=1);

namespace Tests\Fixtures\Specifications;

use Cline\OpenApi\Builders\ApiVersionBuilder;
use Cline\OpenApi\Contracts\ApiVersionSpecificationInterface;
use Cline\OpenApi\Enums\ParameterLocation;
use Cline\OpenApi\OpenApi;

final class TypedPathItemsVersion implements ApiVersionSpecificationInterface
{
    public function describe(ApiVersionBuilder $version): ApiVersionBuilder
    {
        return $version
            ->title('Typed Path Items')
            ->version('5.0.0')
            ->parameterComponent(
                'WebhookToken',
                OpenApi::parameter('X-Webhook-Token', ParameterLocation::Header)
                    ->description('Webhook verification token.')
                    ->schema(OpenApi::schema()->string()),
            )
            ->schemaComponent(
                'TypedPathPayload',
                OpenApi::schema()
                    ->object()
                    ->required('event')
                    ->property('event', OpenApi::schema()->string()),
            )
            ->webhookPathItem(
                'user.changed',
                OpenApi::pathItem()
                    ->summary('Typed webhook')
                    ->description('Typed webhook path item support.')
                    ->parameterReference('WebhookToken')
                    ->serverObject(
                        OpenApi::server()->url('https://hooks.example.com'),
                    )
                    ->operation(
                        'POST',
                        OpenApi::operation()
                            ->operationId('receiveTypedWebhook')
                            ->requestBody(
                                OpenApi::requestBody()
                                    ->required()
                                    ->content(
                                        'application/json',
                                        OpenApi::mediaType()->schema(OpenApi::ref('TypedPathPayload')),
                                    ),
                            )
                            ->response('200', OpenApi::response('processed')),
                    ),
            )
            ->endpoint(TypedPathItemsEndpoint::class);
    }
}
