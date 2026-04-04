<?php declare(strict_types=1);

namespace Cline\OpenApi\Contracts;

use Cline\OpenApi\Builders\EndpointBuilder;

/**
 * Contract for user-defined endpoint (operation) specifications.
 *
 * Implementations receive a fresh {@see EndpointBuilder} and configure it
 * with the HTTP method, path, operation parameters, request body, responses,
 * and any vendor extensions needed for Laravel route binding. The configured
 * builder is consumed by the {@see \Cline\OpenApi\Generator} when assembling
 * the document's `paths` section.
 *
 * ```php
 * final class ListCustomersEndpoint implements EndpointSpecificationInterface
 * {
 *     public function describe(EndpointBuilder $endpoint): EndpointBuilder
 *     {
 *         return $endpoint
 *             ->get('/customers')
 *             ->operationId('listCustomers')
 *             ->response('200', OpenApi::response('OK')->jsonContent(OpenApi::ref('CustomerList')));
 *     }
 * }
 * ```
 */
interface EndpointSpecificationInterface
{
    /**
     * Configure and return the endpoint builder.
     *
     * @param EndpointBuilder $endpoint Fresh builder instance provided by the generator.
     * @return EndpointBuilder The configured builder.
     */
    public function describe(EndpointBuilder $endpoint): EndpointBuilder;
}
