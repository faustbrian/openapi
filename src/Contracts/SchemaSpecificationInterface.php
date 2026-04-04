<?php declare(strict_types=1);

namespace Cline\OpenApi\Contracts;

use Cline\OpenApi\Builders\SchemaBuilder;

/**
 * Contract for user-defined reusable schema specifications.
 *
 * Implementations define a named, reusable schema component that is registered
 * under `components.schemas` in the generated OpenAPI document. The name
 * returned by {@see name()} becomes the component key, and the schema
 * configured in {@see describe()} becomes its value.
 *
 * ```php
 * final class CustomerSchema implements SchemaSpecificationInterface
 * {
 *     public function name(): string
 *     {
 *         return 'Customer';
 *     }
 *
 *     public function describe(SchemaBuilder $schema): SchemaBuilder
 *     {
 *         return $schema
 *             ->object()
 *             ->required('id', 'name', 'email')
 *             ->property('id', OpenApi::schema()->integer())
 *             ->property('name', OpenApi::schema()->string())
 *             ->property('email', OpenApi::schema()->string()->format('email'));
 *     }
 * }
 * ```
 */
interface SchemaSpecificationInterface
{
    /**
     * Return the component name under which this schema is registered.
     *
     * The name becomes the key in `components.schemas` and is used by
     * `$ref` pointers such as `#/components/schemas/Customer`.
     *
     * @return string Component schema name.
     */
    public function name(): string;

    /**
     * Configure and return the schema builder.
     *
     * @param SchemaBuilder $schema Fresh builder instance provided by the generator.
     * @return SchemaBuilder The configured builder.
     */
    public function describe(SchemaBuilder $schema): SchemaBuilder;
}
