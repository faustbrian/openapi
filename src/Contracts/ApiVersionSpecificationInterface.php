<?php declare(strict_types=1);

namespace Cline\OpenApi\Contracts;

use Cline\OpenApi\Builders\ApiVersionBuilder;

/**
 * Contract for user-defined API version specifications.
 *
 * Implementations receive a fresh {@see ApiVersionBuilder} and configure it
 * with the API's title, version, servers, security schemes, endpoint specifications,
 * and schema specifications. The configured builder is then passed to the
 * {@see \Cline\OpenApi\Generator} to produce a complete OpenAPI document.
 *
 * ```php
 * final class CustomersApiV1 implements ApiVersionSpecificationInterface
 * {
 *     public function describe(ApiVersionBuilder $version): ApiVersionBuilder
 *     {
 *         return $version
 *             ->title('Customers API')
 *             ->version('1.0.0')
 *             ->server('https://api.example.com')
 *             ->endpoint(ListCustomersEndpoint::class)
 *             ->endpoint(CreateCustomerEndpoint::class);
 *     }
 * }
 * ```
 */
interface ApiVersionSpecificationInterface
{
    /**
     * Configure and return the API version builder.
     *
     * @param ApiVersionBuilder $version Fresh builder instance provided by the generator.
     * @return ApiVersionBuilder The configured builder.
     */
    public function describe(ApiVersionBuilder $version): ApiVersionBuilder;
}
