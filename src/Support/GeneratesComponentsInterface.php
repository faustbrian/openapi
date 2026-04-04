<?php declare(strict_types=1);

namespace Cline\OpenApi\Support;

/**
 * Marks a specification class as a contributor of reusable OpenAPI component definitions.
 *
 * Specification classes that define inline schemas for their request bodies or responses
 * may also implement this interface to register those schemas under `components.schemas`
 * in the generated document. The generator discovers all implementing classes and calls
 * `generatedComponents()` on each, merging the results into a single components object.
 *
 * Implementing this interface alongside `EndpointSpecificationInterface` or
 * `SchemaSpecificationInterface` ensures that shared schemas are only declared once,
 * keeping the generated OpenAPI document clean and enabling `$ref` references.
 */
interface GeneratesComponentsInterface
{
    /**
     * Return the OpenAPI component definitions contributed by this specification.
     *
     * The returned `GeneratedComponents` instance contains any schema definitions that
     * should be registered globally under `components.schemas`. Return an empty
     * `GeneratedComponents` instance when the specification contributes no reusable components.
     *
     * @return GeneratedComponents The component definitions to register in the document.
     */
    public function generatedComponents(): GeneratedComponents;
}
