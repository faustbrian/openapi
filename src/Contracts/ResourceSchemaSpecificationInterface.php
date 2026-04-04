<?php declare(strict_types=1);

namespace Cline\OpenApi\Contracts;

use Cline\OpenApi\Builders\ResourceSchemaBuilder;

/**
 * Contract for reusable API resource and model schema specifications.
 *
 * Resource schema specifications provide a higher-level abstraction than plain schema components. A single
 * implementation can register the primary schema for a public API model and any related reusable components that should
 * travel with it, such as collection schemas or JSON:API document wrappers.
 *
 * The primary schema returned by {@see name()} is always registered under `components.schemas.{name}`. Additional
 * related components produced by the resource builder are merged into the same `components.schemas` group.
 */
interface ResourceSchemaSpecificationInterface
{
    /**
     * Return the primary schema component name for this reusable API resource.
     */
    public function name(): string;

    /**
     * Configure the reusable resource schema and any related derived components.
     *
     * @param  ResourceSchemaBuilder $resource Fresh builder instance seeded with the resource name.
     * @return ResourceSchemaBuilder The configured builder.
     */
    public function describe(ResourceSchemaBuilder $resource): ResourceSchemaBuilder;
}
