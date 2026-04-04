<?php declare(strict_types=1);

namespace Tests\Fixtures\Laravel\Specifications;

use Cline\OpenApi\Builders\EndpointBuilder;
use Cline\OpenApi\Contracts\EndpointSpecificationInterface;
use Cline\OpenApi\OpenApi;

final class CachedDocumentEndpoint implements EndpointSpecificationInterface
{
    public function describe(EndpointBuilder $endpoint): EndpointBuilder
    {
        return $endpoint
            ->method('GET')
            ->path('/cached-document')
            ->operationId('cachedDocument')
            ->summary('Cached document')
            ->response('200', OpenApi::response('Cached document'));
    }
}
