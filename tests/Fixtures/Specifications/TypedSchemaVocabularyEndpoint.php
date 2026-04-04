<?php declare(strict_types=1);

namespace Tests\Fixtures\Specifications;

use Cline\OpenApi\Builders\EndpointBuilder;
use Cline\OpenApi\Contracts\EndpointSpecificationInterface;
use Cline\OpenApi\OpenApi;

final class TypedSchemaVocabularyEndpoint implements EndpointSpecificationInterface
{
    public function describe(EndpointBuilder $endpoint): EndpointBuilder
    {
        return $endpoint
            ->operationId('showTypedSchemaVocabulary')
            ->method('GET')
            ->path('/typed-schema-vocabulary')
            ->response(
                '200',
                OpenApi::response('Typed schema vocabulary response')
                    ->content(
                        'application/json',
                        OpenApi::mediaType()->schema(OpenApi::ref('TypedSchemaVocabularyResource')),
                    ),
            );
    }
}
