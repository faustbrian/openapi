<?php declare(strict_types=1);

namespace Cline\OpenApi\Exceptions;

use RuntimeException;

use function sprintf;

final class DuplicateOperationIdException extends RuntimeException
{
    public static function forOperationId(string $operationId): self
    {
        return new self(sprintf('The operation id [%s] is defined more than once.', $operationId));
    }
}
