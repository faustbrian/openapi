<?php declare(strict_types=1);

namespace Cline\OpenApi\Exceptions;

use RuntimeException;

use function implode;
use function sprintf;

/**
 * Thrown when a generated OpenAPI document violates structural validation rules.
 */
final class InvalidOpenApiDocumentException extends RuntimeException
{
    /**
     * @param list<string> $errors
     */
    public static function fromErrors(array $errors): self
    {
        return new self(sprintf(
            'The generated OpenAPI document is invalid: %s',
            implode('; ', $errors),
        ));
    }
}
