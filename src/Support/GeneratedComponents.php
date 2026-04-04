<?php declare(strict_types=1);

namespace Cline\OpenApi\Support;

use function array_replace;

/**
 * Holds the set of OpenAPI component definitions emitted by a specification class.
 *
 * Classes that implement `GeneratesComponentsInterface` return an instance of this value
 * object containing any schema definitions they contribute to the document's
 * `components` object. Multiple instances can be combined via `merge()` so the generator
 * can accumulate components from every registered specification without mutation.
 *
 * @psalm-immutable
 */
final readonly class GeneratedComponents
{
    /**
     * Create a new generated components container.
     *
     * @param array<string, array<string, mixed>> $schemas Map of schema name to OpenAPI Schema
     *                                                     Object definition arrays. Each entry is
     *                                                     registered under `components.schemas` in
     *                                                     the final document, keyed by the schema
     *                                                     name (e.g. `'CreateCustomerRequest'`).
     */
    public function __construct(
        public array $schemas = [],
    ) {}

    /**
     * Merge another set of generated components into this one and return the result.
     *
     * Schemas from `$components` take precedence over same-named schemas in the current
     * instance, matching the behaviour of `array_replace`. The original instance is not
     * modified; a new `GeneratedComponents` value object is returned.
     *
     * @param self $components The components to merge into this instance.
     * @return self A new instance containing the combined schema definitions.
     */
    public function merge(self $components): self
    {
        return new self(
            schemas: array_replace($this->schemas, $components->schemas),
        );
    }
}
