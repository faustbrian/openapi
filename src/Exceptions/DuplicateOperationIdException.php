<?php declare(strict_types=1);

namespace Cline\OpenApi\Exceptions;

use RuntimeException;

use function sprintf;

/**
 * Thrown when two endpoint specifications declare the same `operationId`.
 *
 * The OpenAPI specification requires `operationId` values to be unique across
 * the entire document. The {@see \Cline\OpenApi\Generator} validates this
 * constraint during document assembly and throws this exception on the first
 * duplicate found.
 */
final class DuplicateOperationIdException extends RuntimeException
{
    /**
     * Create an exception for the given duplicate operation identifier.
     *
     * @param string $operationId The operation ID that appears more than once.
     * @return self
     */
    public static function forOperationId(string $operationId): self
    {
        return new self(sprintf('The operation id [%s] is defined more than once.', $operationId));
    }
}
