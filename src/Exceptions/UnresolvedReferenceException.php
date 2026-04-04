<?php declare(strict_types=1);

namespace Cline\OpenApi\Exceptions;

use RuntimeException;

use function sprintf;

/**
 * Thrown when a `$ref` pointer in the assembled document cannot be resolved.
 *
 * After document assembly the {@see \Cline\OpenApi\Generator} validates that
 * every `$ref` pointing to `#/components/{type}/{name}` has a matching entry
 * in the document's `components` section. This exception is thrown for any
 * reference that fails this check, indicating a missing component registration.
 */
final class UnresolvedReferenceException extends RuntimeException
{
    /**
     * Create an exception for the given unresolvable reference.
     *
     * @param string $reference The `$ref` value that could not be resolved (e.g. `'#/components/schemas/Customer'`).
     * @return self
     */
    public static function forReference(string $reference): self
    {
        return new self(sprintf('The reference [%s] could not be resolved.', $reference));
    }
}
